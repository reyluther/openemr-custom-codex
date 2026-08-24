<?php
declare(strict_types=1);namespace QSystem3\Tests\Unit;use PHPUnit\Framework\TestCase;use QSystem3\PublicFlow\Translator;use QSystem3\View\PatientView;
final class PatientTranslationTest extends TestCase
{
 public function testAllLanguagesHaveExactlyEnglishKeysAndNoExecutableHtml():void{$en=(new Translator('en'))->all();foreach(Translator::LANGUAGES as$l){$m=(new Translator($l))->all();self::assertSame(array_keys($en),array_keys($m));foreach($m as$v)self::assertDoesNotMatchRegularExpression('/<[^>]+>|javascript:/i',$v);}}
 public function testUnknownLanguageFallsBackToEnglish():void{self::assertSame('English',(new Translator('unknown'))->get('english'));}
 public function testExistingPatientPageRequestsOnlyPatientIdAndRequiredMiddleName():void{$_SESSION['qsystem3_csrf_private_key']=str_repeat('q',32);$html=(new PatientView())->existing(new Translator('en'));self::assertStringContainsString('name="patient_id"',$html);self::assertMatchesRegularExpression('/name="middle_name"[^>]*required/',$html);self::assertStringNotContainsString('name="choice"',$html);self::assertStringNotContainsString('name="dob"',$html);self::assertStringNotContainsString('name="no_middle_name"',$html);unset($_SESSION['qsystem3_csrf_private_key']);}
 public function testFacilityContextIsCarriedInPatientFormActions():void{$_SESSION['qsystem3_csrf_private_key']=str_repeat('q',32);$view=new PatientView('dvmc-bone-joints');self::assertStringContainsString('action="/qsystem3/dvmc-bone-joints/language"',$view->language(new Translator('en')));self::assertStringContainsString('action="/qsystem3/dvmc-bone-joints/checkin/review"',$view->existing(new Translator('en')));unset($_SESSION['qsystem3_csrf_private_key']);}
}
