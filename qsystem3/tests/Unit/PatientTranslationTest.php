<?php
declare(strict_types=1);namespace QSystem3\Tests\Unit;use PHPUnit\Framework\TestCase;use QSystem3\PublicFlow\Translator;
final class PatientTranslationTest extends TestCase
{
 public function testAllLanguagesHaveExactlyEnglishKeysAndNoExecutableHtml():void{$en=(new Translator('en'))->all();foreach(Translator::LANGUAGES as$l){$m=(new Translator($l))->all();self::assertSame(array_keys($en),array_keys($m));foreach($m as$v)self::assertDoesNotMatchRegularExpression('/<[^>]+>|javascript:/i',$v);}}
 public function testUnknownLanguageFallsBackToEnglish():void{self::assertSame('English',(new Translator('unknown'))->get('english'));}
}
