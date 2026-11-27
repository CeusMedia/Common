<?php
/**
 * XMPPHP: The PHP XMPP Library
 * Copyright (C) 2008  Nathanael C. Fritz
 * This file is part of SleekXMPP.
 *
 * XMPPHP is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * XMPPHP is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with XMPPHP; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
 *
 *	@category		Library
 *	@package		CeusMedia_Common_Net_XMPP_XMPPHP
 *	@author			Nathanael C. Fritz <JID: fritzy@netflint.net>
 *	@author			Stephan Wentz <JID: stephan@jabber.wentz.it>
 *	@author			Michael Garvin <JID: gar@netflint.net>
 *	@copyright		2008 Nathanael C. Fritz
 */

namespace CeusMedia\Common\Net\XMPP\XMPPHP;

/**
 * XMPPHP XML Stream
 *
 *	@category		Library
 *	@package		CeusMedia_Common_Net_XMPP_XMPPHP
 *	@author			Nathanael C. Fritz <JID: fritzy@netflint.net>
 *	@author			Stephan Wentz <JID: stephan@jabber.wentz.it>
 *	@author			Michael Garvin <JID: gar@netflint.net>
 *	@copyright		2008 Nathanael C. Fritz
 */
class XMLStream
{
	/** @var resource|null */
	protected $socket;

	/** @var \XMLParser */
	protected $parser;

	/** @var string */
	protected $buffer;

	/** @var int */
	protected $xml_depth = 0;

	/** @var string|null */
	protected $host;

	/** @var int|null */
	protected $port;

	/** @var string */
	protected $stream_start = '<stream>';

	/** @var string */
	protected $stream_end = '</stream>';

	/** @var bool */
	protected $disconnected = false;

	/** @var bool */
	protected $sent_disconnect = false;

	/** @var array<string, string> */
	protected $ns_map = [];

	/** @var array<int, string> */
	protected $current_ns = [];

	/** @var array<int, XMLObj> */
	protected $xmlobj = [];

	/** @var list<array{string, string, string, ?object, int}> */
	protected $nshandlers = [];

	/** @var list<array{array<int, array{?string, string}>, string, ?object}> */
	protected $xpathhandlers = [];

	/** @var array<int, array{string, ?object}> */
	protected $idhandlers = [];

	/** @var list<array{string, string, ?object}> */
	protected $eventhandlers = [];

	/** @var int */
	protected $lastid = 0;

	/** @var string */
	protected $default_ns;

	/** @var array<int, list<string>> */
	protected $until = [];

	/** @var array<int, int> */
	protected $until_count = [];

	/** @var bool */
	protected $until_happened = false;

	/** @var array<int, list<array{string, mixed}>> */
	protected $until_payload = [];

	/** @var Log */
	protected $log;

	/** @var bool */
	protected $reconnect = false;

	/** @var bool */
	protected $been_reset = false;

	/** @var bool */
	protected $is_server;

	/** @var float */
	protected $last_send = 0;

	/** @var bool */
	protected $use_ssl = false;

	/** @var int */
	protected $reconnectTimeout = 30;

	/**
	 * Constructor
	 *
	 * @param string|NULL  $host
	 * @param integer|NULL  $port
	 * @param boolean $printlog
	 * @param integer|NULL  $loglevel
	 * @param boolean $is_server
	 */
	public function __construct( ?string $host = null, ?int $port = null, bool $printlog = false, ?int $loglevel = null, bool $is_server = false )
	{
		$this->reconnect = FALSE;#!$is_server;
		$this->is_server = $is_server;
		$this->host = $host;
		$this->port = $port;
		$this->setupParser();
		$this->log = new Log($printlog, $loglevel ?? Log::LEVEL_INFO);
	}

	/**
	 * Destructor
	 * Cleanup connection
	 */
	public function __destruct()
	{
		if(!$this->disconnected && $this->socket) {
			$this->disconnect();
		}
	}

	/**
	 * Return the log instance
	 *
	 * @return Log
	 */
	public function getLog(): Log
	{
		return $this->log;
	}

	/**
	 * Get next ID
	 *
	 * @return integer
	 */
	public function getId(): int
	{
		$this->lastid++;
		return $this->lastid;
	}

	/**
	 * Set SSL
	 */
	public function useSSL(bool $use=true): void
	{
		$this->use_ssl = $use;
	}

	/**
	 * @param integer $id
	 * @param string  $pointer
	 * @param object|null  $obj
	 */
	public function addIdHandler(int $id, string $pointer, ?object $obj = null): void
	{
		$this->idhandlers[$id] = array($pointer, $obj);
	}

	/**
	 * @param string $name
	 * @param string  $ns
	 * @param string  $pointer
	 * @param object|null  $obj
	 * @param integer $depth
	 */
	public function addHandler(string $name, string $ns, string $pointer, ?object $obj = null, int $depth = 1): void
	{
		#TODO deprication warning
		$this->nshandlers[] = array($name,$ns,$pointer,$obj, $depth);
	}

	/**
	 * @param string $xpath
	 * @param string $pointer
	 * @param object|null $obj
	 */
	public function addXPathHandler(string $xpath, string $pointer, ?object $obj = null): void
	{
		#steps like "{namespace}name" or "name", separated by "/"
		$xpath_array = array();
		preg_match_all('@(?:\{([^}]*)\})?([^/{]+)@', $xpath, $matches, PREG_SET_ORDER);
		foreach($matches as $match) {
			$xpath_array[] = array('' === $match[1] ? null : $match[1], $match[2]);
		}
		$this->xpathhandlers[] = array($xpath_array, $pointer, $obj);
	}

	/**
	 * @param string $name
	 * @param string  $pointer
	 * @param object  $obj
	 */
	public function addEventHandler(string $name, string $pointer, object $obj): void
	{
		$this->eventhandlers[] = array($name, $pointer, $obj);
	}

	/**
	 * Connect to XMPP Host
	 *
	 * @param integer $timeout
	 * @param boolean $persistent
	 * @param boolean $sendinit
	 */
	public function connect(int $timeout = 30, bool $persistent = false, bool $sendinit = true): void
	{
		$this->sent_disconnect = false;
		$starttime = time();

		do {
			$this->disconnected = false;
			$this->sent_disconnect = false;
			if($persistent) {
				$conflag = STREAM_CLIENT_CONNECT | STREAM_CLIENT_PERSISTENT;
			} else {
				$conflag = STREAM_CLIENT_CONNECT;
			}
			$conntype = 'tcp';
			if($this->use_ssl) $conntype = 'ssl';
			$this->log->log("Connecting to $conntype://{$this->host}:{$this->port}");
			try {
				$socket = @stream_socket_client("$conntype://{$this->host}:{$this->port}", $errno, $errstr, $timeout, $conflag);
				$this->socket = false !== $socket ? $socket : null;
			} catch (\Exception $e) {
				throw new Exception($e->getMessage());
			}
			if(!$this->socket) {
				$this->log->log("Could not connect.", Log::LEVEL_ERROR);
				$this->disconnected = true;
				# Take it easy for a few seconds
				sleep(min($timeout, 5));
			}
		} while (!$this->socket && (time() - $starttime) < $timeout);

		if ($this->socket) {
 		stream_set_blocking($this->socket, true);
			if($sendinit) $this->send($this->stream_start);
		} else {
			throw new Exception("Could not connect before timeout.");
		}
	}

	/**
	 * Reconnect XMPP Host
	 */
	public function doReconnect(): void
	{
		if(!$this->is_server) {
			$this->log->log("Reconnecting ($this->reconnectTimeout)...", Log::LEVEL_WARNING);
			$this->connect($this->reconnectTimeout, false, false);
			$this->reset();
			$this->event('reconnect');
		}
	}

	public function setReconnectTimeout(int $timeout): void
	{
		$this->reconnectTimeout = $timeout;
	}

	/**
	 * Disconnect from XMPP Host
	 */
	public function disconnect(): void
	{
		$this->log->log("Disconnecting...", Log::LEVEL_VERBOSE);
		if(false == (bool) $this->socket) {
			return;
		}
		$this->reconnect = false;
		$this->send($this->stream_end);
		$this->sent_disconnect = true;
		$this->processUntil('end_stream', 5);
		$this->disconnected = true;
	}

	/**
	 * Are we are disconnected?
	 *
	 * @return boolean
	 */
	public function isDisconnected(): bool
	{
		return $this->disconnected;
	}

	/**
	 * Core reading tool
	 * 0 -> only read if data is immediately ready
	 * NULL -> wait forever and ever
	 * integer -> process for this amount of time
	 */

	private function __process(?int $maximum=5): bool
	{
		$remaining = $maximum;

		do {
			if(!$this->socket) {
				$this->log->log("Not connected.", Log::LEVEL_VERBOSE);
				$this->disconnected = TRUE;
				return false;
			}
			$socket = $this->socket;
			$starttime = (microtime(true) * 1000000);
			$read = array($socket);
			$write = [];
			$except = [];
			if (is_null($maximum)) {
				$secs = NULL;
				$usecs = NULL;
			} else if ($maximum == 0) {
				$secs = 0;
				$usecs = 0;
			} else {
				$usecs = $remaining % 1000000;
				$secs = intdiv($remaining - $usecs, 1000000);
			}
			$updated = @stream_select($read, $write, $except, $secs, $usecs);
			if ($updated === false) {
				$this->log->log("Error on stream_select()", Log::LEVEL_VERBOSE);
				if ($this->reconnect) {
					$this->doReconnect();
				} else {
					fclose($socket);
					$this->socket = NULL;
					$this->disconnected = TRUE;
					return false;
				}
			} else if ($updated > 0) {
				# XXX: Is this big enough?
				$buff = @fread($socket, 4096);
				if(!$buff) {
					if($this->reconnect) {
						$this->doReconnect();
					} else {
						fclose($socket);
						$this->socket = NULL;
						$this->disconnected = TRUE;
						return false;
					}
				} else {
					$this->log->log("RECV: $buff", Log::LEVEL_VERBOSE);
					xml_parse($this->parser, $buff, false);
				}
			} else {
				# $updated == 0 means no changes during timeout.
			}
			$endtime = (microtime(true)*1000000);
			$time_past = (int) round($endtime - $starttime);
			if (!is_null($remaining)) {
				$remaining = $remaining - $time_past;
			}
		} while (is_null($maximum) || $remaining > 0);
		return true;
	}

	/**
	 * Process
	 *
	 * @return bool
	 */
	public function process(): bool
	{
		return $this->__process(NULL);
	}

	/**
	 * Process until a timeout occurs
	 *
	 * @param integer $timeout
	 * @return bool
	 */
	public function processTime(?int $timeout=NULL): bool
	{
		if (is_null($timeout)) {
			return $this->__process(NULL);
		} else {
			return $this->__process($timeout * 1000000);
		}
	}

	/**
	 * Process until a specified event or a timeout occurs
	 *
	 * @param string|list<string> $event
	 * @param integer $timeout
	 * @return array
	 */
	public function processUntil(string|array $event, int $timeout=-1): array
	{
		$start = time();
		if(!is_array($event)) $event = array($event);
		$this->until[] = $event;
		end($this->until);
		$event_key = key($this->until);
		reset($this->until);
		$this->until_count[$event_key] = 0;
		$updated = '';
		while(!$this->disconnected and $this->until_count[$event_key] < 1 and (time() - $start < $timeout or $timeout == -1)) { // @phpstan-ignore-line smaller.alwaysTrue
			$this->__process();
		}
		if(array_key_exists($event_key, $this->until_payload)) {
			$payload = $this->until_payload[$event_key];
			unset($this->until_payload[$event_key]);
			unset($this->until_count[$event_key]);
			unset($this->until[$event_key]);
		} else {
			$payload = [];
		}
		return $payload;
	}

	/**
	 * Obsolete?
	 */
	public function Xapply_socket($socket): void // @phpstan-ignore-line
	{
		$this->socket = $socket;
	}

	/**
	 * XML start callback
	 *
	 * @see xml_set_element_handler
	 *
	 * @param resource $parser
	 * @param string   $name
	 */
	public function startXML($parser, string $name, array $attr): void
	{
		if($this->been_reset) {
			$this->been_reset = false;
			$this->xml_depth = 0;
		}
		$this->xml_depth++;
		if(array_key_exists('XMLNS', $attr)) {
			$this->current_ns[$this->xml_depth] = $attr['XMLNS'];
		} else {
			$this->current_ns[$this->xml_depth] = $this->current_ns[$this->xml_depth - 1];
			if(!$this->current_ns[$this->xml_depth]) $this->current_ns[$this->xml_depth] = $this->default_ns;
		}
		$ns = $this->current_ns[$this->xml_depth];
		foreach($attr as $key => $value) {
			if(strstr($key, ":")) {
				$key = explode(':', $key);
				$key = $key[1];
				$this->ns_map[$key] = $value;
			}
		}
		if(!strstr($name, ":") === false){
			$name = explode(':', $name);
			$ns = $this->ns_map[$name[0]];
			$name = $name[1];
		}
		$obj = new XMLObj($name, $ns, $attr);
		if($this->xml_depth > 1) {
			$this->xmlobj[$this->xml_depth - 1]->subs[] = $obj;
		}
		$this->xmlobj[$this->xml_depth] = $obj;
	}

	/**
	 * XML end callback
	 *
	 * @see xml_set_element_handler
	 *
	 * @param resource $parser
	 * @param string   $name
	 */
	public function endXML($parser, string $name): void
	{
		#$this->log->log("Ending $name", Log::LEVEL_DEBUG);
		#print "$name\n";
		if($this->been_reset) {
			$this->been_reset = false;
			$this->xml_depth = 0;
		}
		$this->xml_depth--;
		if($this->xml_depth == 1) {
			#clean-up old objects
			#$found = false; #FIXME This didn't appear to be in use --Gar
			foreach($this->xpathhandlers as $handler) {
				if (array_key_exists(2, $this->xmlobj)) {
					$searchxml = $this->xmlobj[2];
					$nstag = array_shift($handler[0]);
					if ($nstag === null) continue;
					if (($nstag[0] == null or $searchxml->ns == $nstag[0]) and ($nstag[1] == "*" or $nstag[1] == $searchxml->name)) {
						foreach($handler[0] as $nstag) {
							if ($searchxml !== null and $searchxml->hasSub($nstag[1], $nstag[0])) {
								$searchxml = $searchxml->sub($nstag[1], ns: $nstag[0]);
							} else {
								$searchxml = null;
								break;
							}
						}
						if ($searchxml !== null) {
							if($handler[2] === null) $handler[2] = $this;
							$this->log->log("Calling {$handler[1]}", Log::LEVEL_DEBUG);
							$handler[2]->{$handler[1]}($this->xmlobj[2]);
						}
					}
				}
			}
			$searchxml = null;
			foreach($this->nshandlers as $handler) {
				if($handler[4] != 1 and array_key_exists(2, $this->xmlobj) and  $this->xmlobj[2]->hasSub($handler[0])) {
					$searchxml = $this->xmlobj[2]->sub($handler[0]);
				} elseif(array_key_exists(2, $this->xmlobj)) {
					$searchxml = $this->xmlobj[2];
				}
				/** @var XMLObj|null $searchxml */
				if($searchxml !== null and $searchxml->name == $handler[0] and ($searchxml->ns == $handler[1] or (!$handler[1] and $searchxml->ns == $this->default_ns))) {
					if($handler[3] === null) $handler[3] = $this;
					$this->log->log("Calling {$handler[2]}", Log::LEVEL_DEBUG);
					$handler[3]->{$handler[2]}($this->xmlobj[2]);
				}
			}
			foreach($this->idhandlers as $id => $handler) {
				if(array_key_exists('id', $this->xmlobj[2]->attrs) and $this->xmlobj[2]->attrs['id'] == $id) {
					if($handler[1] === null) $handler[1] = $this;
					$handler[1]->{$handler[0]}($this->xmlobj[2]);
					#id handlers are only used once
					unset($this->idhandlers[$id]);
					break;
				}
			}
			#keep only the stream element (depth 1), with its key, for the next stanza
			$this->xmlobj = array_slice($this->xmlobj, 0, 1, true);
			if(isset($this->xmlobj[1])) {
				$this->xmlobj[1]->subs = [];
			}
		}
		if($this->xml_depth == 0 and !$this->been_reset) { // @phpstan-ignore-line booleanNot.alwaysTrue
			if(!$this->disconnected) {
				if(!$this->sent_disconnect) {
					$this->send($this->stream_end);
				}
				$this->disconnected = true;
				$this->sent_disconnect = true;
				if($this->socket) {
					fclose($this->socket);
					$this->socket = NULL;
				}
				if($this->reconnect) {
					$this->doReconnect();
				}
			}
			$this->event('end_stream');
		}
	}

	/**
	 * XML character callback
	 * @see xml_set_character_data_handler
	 *
	 * @param resource $parser
	 * @param string   $data
	 */
	public function charXML($parser, string $data): void
	{
		if(array_key_exists($this->xml_depth, $this->xmlobj)) {
			$this->xmlobj[$this->xml_depth]->data .= $data;
		}
	}

	/**
	 * @param string $name
	 * @param array|null $payload
	 */
	public function event(string $name, ?array $payload = null): void
	{
		$this->log->log("EVENT: $name", Log::LEVEL_DEBUG);
		foreach($this->eventhandlers as $handler) {
			if($name == $handler[0]) {
				if($handler[2] === null) {
					$handler[2] = $this;
				}
				$handler[2]->{$handler[1]}($payload);
			}
		}
		foreach($this->until as $key => $until) {
			if(is_array($until)) {
				if(in_array($name, $until)) {
					$this->until_payload[$key][] = array($name, $payload);
					if(!isset($this->until_count[$key])) {
						$this->until_count[$key] = 0;
					}
					$this->until_count[$key] += 1;
					#$this->until[$key] = false;
				}
			}
		}
	}

	/**
	 * Read from socket
	 */
	public function read(): bool
	{
		if(!$this->socket) {
			return false;
		}
		$socket = $this->socket;
		$buff = @fread($socket, 1024);
		if(!$buff) {
			if($this->reconnect) {
				$this->doReconnect();
			} else {
				fclose($socket);
				return false;
			}
		} else {
			$this->log->log("RECV: $buff", Log::LEVEL_VERBOSE);
			xml_parse($this->parser, $buff, false);
		}
		return true;
	}

	/**
	 * Send to socket
	 *
	 * @param string $msg
	 */
	public function send(string $msg, ?int $timeout=NULL): int|bool
	{
		if(!$this->socket) {
			throw new Exception("Not connected.");
		}
		$socket = $this->socket;
		if (is_null($timeout)) {
			$secs = NULL;
			$usecs = NULL;
		} else if ($timeout == 0) {
			$secs = 0;
			$usecs = 0;
		} else {
			$maximum = $timeout * 1000000;
			$usecs = $maximum % 1000000;
			$secs = intdiv($maximum - $usecs, 1000000);
		}

		$read = [];
		$write = array($socket);
		$except = [];

		$select = @stream_select($read, $write, $except, $secs, $usecs);

		if($select === False) {
			$this->log->log("ERROR sending message; reconnecting.");
			$this->doReconnect();
			# TODO: retry send here
			return false;
		} elseif ($select > 0) {
			$this->log->log("Socket is ready; send it.", Log::LEVEL_VERBOSE);
		} else {
			$this->log->log("Socket is not ready; break.", Log::LEVEL_ERROR);
			return false;
		}
		$sentbytes = @fwrite($socket, $msg);
		if($sentbytes === FALSE) {
			$this->log->log("ERROR sending message; reconnecting.", Log::LEVEL_ERROR);
			$this->doReconnect();
			return false;
		}
		$this->log->log("SENT: " . mb_substr($msg, 0, $sentbytes, '8bit'), Log::LEVEL_VERBOSE);
		$this->log->log("Successfully sent $sentbytes bytes.", Log::LEVEL_VERBOSE);
		return $sentbytes;
	}

	public function time(): float
	{
		list($usec, $sec) = explode(" ", microtime());
		return (float)$sec + (float)$usec;
	}

	/**
	 * Reset connection
	 */
	public function reset(): void
	{
		$this->xml_depth = 0;
		$this->xmlobj = [];
		$this->setupParser();
		if(!$this->is_server) {
			$this->send($this->stream_start);
		}
		$this->been_reset = true;
	}

	/**
	 * Setup the XML parser
	 */
	public function setupParser(): void
	{
		$this->parser = xml_parser_create('UTF-8');
		xml_parser_set_option($this->parser, XML_OPTION_SKIP_WHITE, 1);
		xml_parser_set_option($this->parser, XML_OPTION_TARGET_ENCODING, 'UTF-8');
		xml_set_element_handler($this->parser, $this->startXML(...), $this->endXML(...));
		xml_set_character_data_handler($this->parser, $this->charXML(...));
	}

	public function readyToProcess(): bool
	{
		if(!$this->socket) {
			return false;
		}
		$read = array($this->socket);
		$write = [];
		$except = [];
		$updated = @stream_select($read, $write, $except, 0);
		return (($updated !== false) && ($updated > 0));
	}
}
