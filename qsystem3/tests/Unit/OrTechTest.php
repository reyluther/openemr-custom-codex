<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Service\OrTechDocxGenerator;
use QSystem3\Repository\OrStaffNameRepository;
use QSystem3\Repository\OperativeTechniqueTemplateRepository;
use QSystem3\Tests\Support\FakeDatabaseAdapter;
use QSystem3\View\OrTechView;
use QSystem3\Controller\OrTechController;
use QSystem3\Service\ProcedureCaseRateCatalog;
use QSystem3\Service\OrTechDemographicFormatter;
use QSystem3\Service\ProviderNameFormatter;

final class OrTechTest extends TestCase
{
    public function testGeneratedDocxPreservesTemplateAndPrefillsAvailableData(): void
    {
        $template = dirname(__DIR__, 3) . '/docs/ortech.odt.docx';
        $record = [
            'patient_pid' => 3005, 'fname' => 'Ana', 'mname' => 'Maria', 'lname' => 'Santos',
            'date_of_birth' => '1990-02-03', 'age' => '36', 'sex' => 'Female',
            'marital_status' => 'Married', 'provider_name' => 'Rey Luther C. Itchon,MD',
            'procedure_name' => 'Knee <arthroscopy>', 'asc_transferred_at' => '2026-08-27 10:00:00',
            'assist' => 'Assistant Name', 'anesthesiologist' => 'Anesthesia Name', 'scrub' => 'Scrub Name',
            'circulating' => 'Circulating Name', 'anesthesia_used' => 'Regional', 'time_started' => '08:30',
            'time_ended' => '09:30', 'preoperative_diagnosis' => 'Pre-op', 'postoperative_diagnosis' => 'Post-op',
            'findings' => 'Findings value', 'operative_technique' => 'Technique value',
            'rvs_code' => '12345', 'first_case_rate' => '1000', 'second_case_rate' => '500', 'case_type' => 'major',
        ];
        $bytes = (new OrTechDocxGenerator($template))->generate($record);
        $temporary = tempnam(sys_get_temp_dir(), 'or-tech-test-');
        self::assertNotFalse($temporary);
        file_put_contents($temporary, $bytes);
        $master = new \ZipArchive();
        $generated = new \ZipArchive();
        self::assertTrue($master->open($template));
        self::assertTrue($generated->open($temporary));
        $xml = $generated->getFromName('word/document.xml');
        self::assertIsString($xml);
        foreach (['8/27/26', 'Ana M. Santos', '2/3/90', '36/F', '>M<', 'Rey Luther C. Itchon,MD', 'Knee &lt;arthroscopy&gt;', 'Assistant Name', 'Anesthesia Name', 'Scrub Name', 'Circulating Name', 'Regional', '08:30', '09:30', 'Pre-op', 'Post-op', 'Findings value', 'Technique value', 'RVS code: 12345', '1st case rate: 1000', '2nd case rate: 500'] as $value) {
            self::assertStringContainsString($value, $xml);
        }
        self::assertStringNotContainsString('3005', $xml);
        self::assertSame(3, substr_count($xml, 'w:left="2952" w:hanging="2952"'));
        self::assertSame(2, substr_count($xml, '<w:t xml:space="preserve">X</w:t>'));
        $document = new \DOMDocument();
        self::assertTrue($document->loadXML($xml));
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $caseBoxes = $xpath->query('//w:p[contains(normalize-space(string(.)), "Major Case") and contains(normalize-space(string(.)), "Minor Case")]//w:txbxContent/w:p');
        self::assertNotFalse($caseBoxes);
        self::assertSame(4, $caseBoxes->length);
        self::assertSame('', trim((string)$caseBoxes->item(0)?->textContent));
        self::assertSame('', trim((string)$caseBoxes->item(1)?->textContent));
        self::assertSame('X', trim((string)$caseBoxes->item(2)?->textContent));
        self::assertSame('X', trim((string)$caseBoxes->item(3)?->textContent));
        $techniqueParagraph = $xpath->query('//w:p[normalize-space(string(.))="Operative technique:"]/following-sibling::w:p[1]')?->item(0);
        self::assertInstanceOf(\DOMElement::class, $techniqueParagraph);
        self::assertSame('Technique value', trim((string)$techniqueParagraph->textContent));
        $techniqueSpacing = $xpath->query('./w:pPr/w:spacing', $techniqueParagraph)?->item(0);
        self::assertInstanceOf(\DOMElement::class, $techniqueSpacing);
        self::assertSame('200', $techniqueSpacing->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'line'));
        self::assertSame($master->getFromName('word/styles.xml'), $generated->getFromName('word/styles.xml'));
        self::assertSame($master->getFromName('word/media/image1.png'), $generated->getFromName('word/media/image1.png'));
        self::assertSame($master->getFromName('word/media/image2.png'), $generated->getFromName('word/media/image2.png'));
        self::assertSame(5, substr_count($xml, '<w:noWrap/>'));
        self::assertSame(5, substr_count($xml, '<w:tcFitText/>'));
        $master->close();
        $generated->close();
        unlink($temporary);
    }

    public function testDownloadNameUsesFormDateAndPatientLastName(): void
    {
        $controller = (new \ReflectionClass(OrTechController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(OrTechController::class, 'filename');
        self::assertSame('08-28-2026_Dela_Cruz.docx', $method->invoke($controller, ['lname'=>'Dela Cruz'], ['date'=>'08/28/2026']));
    }

    public function testPreparationFormUsesSeparateAndSharedNameLists(): void
    {
        $_SESSION = [];
        $record = ['queue_id'=>91,'patient_pid'=>3005,'fname'=>'Ana','mname'=>'Maria','lname'=>'Santos','asc_transferred_at'=>'2026-08-27','date_of_birth'=>'1990-02-03','age'=>'36','sex'=>'Female','marital_status'=>'Married','provider_name'=>'Rey Itchon','procedure_name'=>'Arthroscopy'];
        $html = (new OrTechView())->form($record, ['Dr Anesthesia'], ['Nurse One'], '/qsystem3/dvmc/asc/or-tech', [['id'=>7,'title'=>'Knee technique','technique_text'=>'Incision & closure']]);
        self::assertSame(1, substr_count($html, 'data-name-combobox="anesthesiologist"'));
        self::assertSame(3, substr_count($html, 'data-name-combobox="or-staff"'));
        self::assertStringContainsString('data-name-option="Dr Anesthesia"', $html);
        self::assertSame(3, substr_count($html, 'data-name-option="Nurse One"'));
        self::assertSame(3, substr_count($html, 'data-delete-name="Nurse One"'));
        self::assertSame(3, substr_count($html, 'data-delete-endpoint="/qsystem3/dvmc/asc/or-staff/delete"'));
        self::assertSame(1, substr_count($html, 'data-delete-name="Dr Anesthesia"'));
        self::assertSame(1, substr_count($html, 'data-delete-endpoint="/qsystem3/dvmc/asc/anesthesiologists/delete"'));
        self::assertStringContainsString('>Dr Anesthesia</button>', $html);
        self::assertSame(3, substr_count($html, '>Nurse One</button>'));
        self::assertStringContainsString('name="hospital_number" maxlength="120" value=""', $html);
        self::assertStringContainsString('name="patient_name" maxlength="120" value="Ana M. Santos"', $html);
        self::assertStringContainsString('name="age_sex" maxlength="120" value="36/F"', $html);
        self::assertStringContainsString('name="civil_status" maxlength="120" value="M"', $html);
        self::assertStringContainsString('name="case_type" value="major"', $html);
        self::assertStringContainsString('name="case_type" value="minor"', $html);
        self::assertStringContainsString('data-procedure-search', $html);
        self::assertStringContainsString('/qsystem3/dvmc/asc/procedures', $html);
        self::assertStringContainsString('/qsystem3/public/assets/or-tech.js', $html);
        self::assertStringContainsString('name="first_case_rate" maxlength="120" value="" readonly data-case-rate="first"', $html);
        self::assertStringContainsString('name="second_case_rate" maxlength="120" value="" readonly data-case-rate="second"', $html);
        $javascript = file_get_contents(dirname(__DIR__, 2).'/public/assets/or-tech.js');
        self::assertStringContainsString("join('; ')", $javascript);
        self::assertStringContainsString("event.key !== 'Enter'", $javascript);
        self::assertStringContainsString('procedure.rvs_code.toLowerCase()', $javascript);
        self::assertStringContainsString('<input type="hidden" name="rvs_code" value="">', $html);
        self::assertStringNotContainsString('>RVS code<input', $html);
        self::assertStringContainsString('class="procedure-picker-backdrop"', $html);
        self::assertStringContainsString('or-tech.js?v=7', $html);
        self::assertStringContainsString('data-template-save', $html);
        self::assertStringContainsString('data-template-browse', $html);
        self::assertStringContainsString('data-save-endpoint="/qsystem3/dvmc/asc/operative-techniques/save"', $html);
        self::assertStringContainsString('data-delete-endpoint="/qsystem3/dvmc/asc/operative-techniques/delete"', $html);
        self::assertStringContainsString('data-template-id="7" data-template-text="Incision &amp; closure"', $html);
        self::assertStringContainsString('>Knee technique</button>', $html);
        self::assertStringContainsString('value = procedure.rvs_code', $javascript);
        self::assertStringNotContainsString('fields.rvs_code.value', $javascript);
    }

    public function testDemographicsUseShortEditableDisplayValues(): void
    {
        $formatter = new OrTechDemographicFormatter();
        $record = ['fname'=>'Marlon','mname'=>'Carlos','lname'=>'Dela Cruz','age'=>'40','sex'=>'Male','marital_status'=>'Single'];
        self::assertSame('Marlon C. Dela Cruz', $formatter->name($record));
        self::assertSame('40/M', $formatter->ageSex($record));
        self::assertSame('S', $formatter->civilStatus($record));
        self::assertSame('SEP', $formatter->civilStatus(['marital_status'=>'Separated']));
        self::assertSame('DP', $formatter->civilStatus(['marital_status'=>'Domestic Partner']));
    }

    public function testProviderNameUsesMiddleInitialAndMdSuffix(): void
    {
        $formatter = new ProviderNameFormatter();
        self::assertSame('Rey Luther C. Itchon,MD', $formatter->format([
            'provider_fname' => 'Rey Luther',
            'provider_mname' => 'Concepcion',
            'provider_lname' => 'Itchon',
        ]));
        self::assertSame('', $formatter->format([]));
    }

    public function testAnnexBDescriptionSearchReturnsRvsAndCaseRate(): void
    {
        $catalog = new ProcedureCaseRateCatalog(dirname(__DIR__, 2).'/data/annexb-procedure-rates.json');
        $matches = $catalog->search('incision drainage abscess carbuncle');
        self::assertNotEmpty($matches);
        self::assertSame('10060', $matches[0]['rvs_code']);
        self::assertSame('7,098.00', $matches[0]['case_rate']);
        self::assertStringContainsString('SUPPURATIVE HIDRADENITIS', $matches[0]['description']);
        $metadata = json_decode((string)file_get_contents(dirname(__DIR__, 2).'/data/annexb-procedure-rates.json'), true);
        self::assertSame('rvs_code', $metadata['or_tech_case_rate_field_value']);
        self::assertGreaterThan(4000, count($metadata['procedures']));
    }

    public function testNamesAreRememberedByCategoryAndMigrationDefinesUniqueList(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->allResults = [[['display_name'=>'Dr A']], [['display_name'=>'Nurse B']]];
        $repo = new OrStaffNameRepository($db);
        self::assertSame(['Dr A'], $repo->names(OrStaffNameRepository::ANESTHESIOLOGIST));
        self::assertSame(['Nurse B'], $repo->names(OrStaffNameRepository::OR_STAFF));
        $repo->remember(OrStaffNameRepository::OR_STAFF, '  Nurse   B  ', 'dvmcasc');
        self::assertSame(['or_staff','Nurse B','nurse b','dvmcasc'], $db->queries[2]['parameters']);
        $repo->remember(OrStaffNameRepository::ANESTHESIOLOGIST, '  Wendell   Fabros, MD  ', 'dvmcasc');
        self::assertSame(['anesthesiologist','Wendell Fabros, MD','wendell fabros, md','dvmcasc'], $db->queries[3]['parameters']);
        $repo->delete(OrStaffNameRepository::OR_STAFF, '  Nurse   B  ');
        self::assertSame(['or_staff','nurse b'], $db->queries[4]['parameters']);
        $repo->delete(OrStaffNameRepository::ANESTHESIOLOGIST, ' Dr A ');
        self::assertSame(['anesthesiologist','dr a'], $db->queries[5]['parameters']);
        $sql = file_get_contents(dirname(__DIR__, 2).'/migrations/009_qsystem3_or_staff_names.sql');
        self::assertStringContainsString('qsystem3_or_staff_names', $sql);
        self::assertStringContainsString('uq_qsystem3_or_staff_name', $sql);
    }

    public function testOperativeTechniqueTemplatesCanBeListedSavedAndDeleted(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->allResults = [[['id'=>7,'title'=>'Knee technique','technique_text'=>'Text']]];
        $db->oneResults = [['id'=>7,'title'=>'Knee technique','technique_text'=>'Updated text']];
        $repo = new OperativeTechniqueTemplateRepository($db);
        self::assertSame('Knee technique', $repo->all()[0]['title']);
        $saved = $repo->save('  Knee   technique ', ' Updated text ', 'dvmcasc');
        self::assertSame('Updated text', $saved['technique_text']);
        self::assertSame(['Knee technique','knee technique','Updated text','dvmcasc'], $db->queries[1]['parameters']);
        self::assertSame(['knee technique'], $db->queries[2]['parameters']);
        $repo->delete(7);
        self::assertSame([7], $db->queries[3]['parameters']);
        $migration = file_get_contents(dirname(__DIR__, 2).'/migrations/010_qsystem3_operative_technique_templates.sql');
        self::assertStringContainsString('qsystem3_operative_technique_templates', $migration);
        self::assertStringContainsString('uq_qsystem3_operative_technique_title', $migration);
    }
}
