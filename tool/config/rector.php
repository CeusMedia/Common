<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\Class_\InlineConstructorDefaultToPropertyRector;
use Rector\Config\RectorConfig;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php56\Rector\FuncCall\PowToExpRector;
use Rector\Php56\Rector\FunctionLike\AddDefaultValueForUndefinedVariableRector;
use Rector\Php73\Rector\BooleanOr\IsCountableRector;
use Rector\Php73\Rector\FuncCall\RegexDashEscapeRector;
use Rector\Php74\Rector\Closure\ClosureToArrowFunctionRector;
use Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayAnyRector;
use Rector\Php85\Rector\FuncCall\OrdSingleByteRector;
use Rector\Set\ValueObject\LevelSetList;

return static function (RectorConfig $rectorConfig): void {
	$rectorConfig->paths([
		__DIR__ . '/../../src'
	]);
	$skipFolders	= [
		__DIR__ . '/../../src/UI',
	];
	$skipFiles	= [
		__DIR__ . '/../../src/Net/XMPP/XMPPHP',
		__DIR__ . '/../../src/FS/File/YAML/Spyc.php',
	];

	$rectorConfig->indent( "\t", 1 );
	$rectorConfig->phpVersion( 80500 );

	$rectorConfig->sets([
//		LevelSetList::UP_TO_PHP_54,
//		LevelSetList::UP_TO_PHP_55,
//		LevelSetList::UP_TO_PHP_56,
//		LevelSetList::UP_TO_PHP_70,
//		LevelSetList::UP_TO_PHP_71,
//		LevelSetList::UP_TO_PHP_72,
//		LevelSetList::UP_TO_PHP_73,
//		LevelSetList::UP_TO_PHP_74,
//		LevelSetList::UP_TO_PHP_80,
//		LevelSetList::UP_TO_PHP_81,
//		LevelSetList::UP_TO_PHP_82,
//		LevelSetList::UP_TO_PHP_83,
//		LevelSetList::UP_TO_PHP_84,
		LevelSetList::UP_TO_PHP_85,
	]);
	$skipRules	= [
		// Set 5.5
		StringClassNameToClassConstantRector::class,
		// Set 5.6
		PowToExpRector::class,
		//	# inspired by level in psalm - https://github.com/vimeo/psalm/blob/82e0bcafac723fdf5007a31a7ae74af1736c9f6f/tests/FileManipulationTest.php#L1063
#		AddDefaultValueForUndefinedVariableRector::class,
		// Set 7.3
		IsCountableRector::class,
		RegexDashEscapeRector::class,
		// Set 7.4
		ClosureToArrowFunctionRector::class,
	];
	$rectorConfig->skip(array_merge($skipFolders, $skipFiles, $skipRules, [
		// Set 8.0: promotion would rename constructor parameters (breaks named arguments) or drop property defaults of base classes
		ClassPropertyAssignToConstructorPromotionRector::class => [
			__DIR__ . '/../../src/ADT/Collection.php',
			__DIR__ . '/../../src/ADT/Collection/Dictionary.php',
			__DIR__ . '/../../src/ADT/Collection/Queue.php',
			__DIR__ . '/../../src/ADT/Collection/Stack.php',
			__DIR__ . '/../../src/CLI/Fork/Abstraction.php',
			__DIR__ . '/../../src/Exception/Template.php',
			__DIR__ . '/../../src/FS/File/INI/Reader.php',
			__DIR__ . '/../../src/FS/File/INI/SectionReader.php',
			__DIR__ . '/../../src/FS/File/PHP/Lister.php',
			__DIR__ . '/../../src/FS/File/TodoLister.php',
			__DIR__ . '/../../src/FS/Folder/Treeview/Json.php',
			__DIR__ . '/../../src/Net/AtomServerTime.php',
			__DIR__ . '/../../src/XML/DOM/Node.php',
		],
		// Set 8.1: spl_autoload_unregister() needs the identical callable used on register, a new closure never matches
		ArrayToFirstClassCallableRector::class => [
			__DIR__ . '/../../src/Loader.php',
			__DIR__ . '/../../src/FS/Autoloader',
		],
		// Set 8.4: hasCycle() passes $visited by reference, an arrow function would only get a copy
		ForeachToArrayAnyRector::class => [
			__DIR__ . '/../../src/ADT/Graph/Weighted.php',
		],
		// Set 8.5: ord( $x[0] ) fails on NULL or empty strings, fixed manually using a helper method
		OrdSingleByteRector::class => [
			__DIR__ . '/../../src/Alg/JS/Minifier.php',
		],
	]));



//	applied, lately
//	PowToExp
//	$rectorConfig->rule(TypedPropertyRector::class);
//	$rectorConfig->rule(RestoreDefaultNullToNullableTypePropertyRector::class);
//	$rectorConfig->rule(ArrayKeyExistsOnPropertyRector::class);
//	$rectorConfig->rule(RealToFloatTypeCastRector::class);
//	$rectorConfig->rule(CurlyToSquareBracketArrayStringRector::class);
//	$rectorConfig->rule(ArraySpreadInsteadOfArrayMergeRector::class);
//	$rectorConfig->rule(NullCoalescingOperatorRector::class);
//	$rectorConfig->rule(ChangeReflectionTypeToStringToGetNameRector::class);
//	$rectorConfig->rule(ExportToReflectionFunctionRector::class);
//	$rectorConfig->rule(AddLiteralSeparatorToNumberRector::class);
//	$rectorConfig->rule(FilterVarToAddSlashesRector::class);
//	$rectorConfig->rule(MbStrrposEncodingArgumentPositionRector::class);



//	NEXT AIM
//  - Set 8.0
//	$rectorConfig->rule(...::class);

};
