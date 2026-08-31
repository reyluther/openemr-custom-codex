<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use QSystem3\Authorization\OpenEmrAclAuthorization;
use QSystem3\Controller\SecretaryController;
use QSystem3\Controller\StaffHomeController;
use QSystem3\Controller\AdminController;
use QSystem3\Controller\LocationSelectionController;
use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Http\Router;
use QSystem3\Infrastructure\AdodbDatabaseAdapter;
use QSystem3\Repository\PatientAccessAuditRepository;
use QSystem3\Repository\SecretaryQueueRepository;
use QSystem3\Repository\LocationRepository;
use QSystem3\Repository\UserLocationRepository;
use QSystem3\Repository\AdminAuditRepository;
use QSystem3\Service\PatientSearchService;
use QSystem3\Service\PatientSummaryService;
use QSystem3\View\SecretaryView;
use QSystem3\View\AdminView;
use QSystem3\Service\LocationContext;
use QSystem3\Service\LocationAdministrationService;
use QSystem3\Service\OpenEmrStaffEligibility;
use QSystem3\Controller\DoctorController;
use QSystem3\Repository\DoctorQueueRepository;
use QSystem3\Repository\QueueEntryRepository;
use QSystem3\Repository\QueueEventRepository;
use QSystem3\Repository\AscItemRepository;
use QSystem3\Repository\SchedulerStateRepository;
use QSystem3\Service\ProviderQueueScope;
use QSystem3\Service\QueueWorkflowService;
use QSystem3\Service\SchedulerPersistenceService;
use QSystem3\View\DoctorView;
use QSystem3\Controller\PendingAdminController;
use QSystem3\Repository\PendingAdminRepository;
use QSystem3\Repository\PublicIntakeRepository;
use QSystem3\PublicFlow\IntakeValidator;
use QSystem3\Service\OpenEmrPatientCreator;
use QSystem3\Service\PendingPatientWorkflowService;
use QSystem3\View\PendingAdminView;
use QSystem3\Controller\AscController;
use QSystem3\Repository\AscQueueRepository;
use QSystem3\View\AscView;
use QSystem3\Controller\AsrController;
use QSystem3\Repository\AsrRepository;
use QSystem3\Service\AsrService;
use QSystem3\Service\AsrOdtGenerator;
use QSystem3\Controller\OrTechController;
use QSystem3\Service\OrTechDocxGenerator;
use QSystem3\Repository\OrStaffNameRepository;
use QSystem3\Repository\OperativeTechniqueTemplateRepository;
use QSystem3\View\OrTechView;
use QSystem3\Service\ProcedureCaseRateCatalog;

$request = Request::fromGlobals();
$authorization = new OpenEmrAclAuthorization();
$database = new AdodbDatabaseAdapter($GLOBALS['adodb']['db']);
$queues = new SecretaryQueueRepository($database);
$locations = new LocationRepository($database);
$assignments = new UserLocationRepository($database);
$locationContext = new LocationContext($assignments);
$facilityRoute = null;
if (preg_match('#^/qsystem3/([a-z0-9-]+)/(doctor|secretary|asc)(/.*)?$#', $request->path, $matches)) {
    $facilityRoute = $locations->findByCode($matches[1]);
    $role = match ($matches[2]) { 'doctor' => 'provider', 'secretary' => 'secretary', 'asc' => 'asc_nurse' };
    $username = trim((string)($_SESSION['authUser'] ?? ''));
    if ($facilityRoute === null || $username === '') {
        Response::text('Facility route is not authorized.', 403)->send();
        exit;
    }
    try {
        $locationContext->select($username, $role, (int)$facilityRoute['id']);
    } catch (Throwable) {
        Response::text('Facility route is not authorized.', 403)->send();
        exit;
    }
    $suffix = $matches[3] ?? '';
    $base = match ($matches[2]) { 'doctor' => '/qsystem3/doctor', 'secretary' => '/qsystem3/secretary', 'asc' => '/qsystem3/asc' };
    $request = new Request($request->method, $base . $suffix, $request->query, $request->post);
}
$eligibility = new OpenEmrStaffEligibility($database);
$view = new SecretaryView();
$queueEntries = new QueueEntryRepository($database, new QueueEventRepository($database));
$queueWorkflow = new QueueWorkflowService($database, $queueEntries, new AscItemRepository($database));
$secretary = new SecretaryController(
    $authorization,
    $queues,
    new PatientSearchService($database),
    new PatientSummaryService($database),
    new PatientAccessAuditRepository($database),
    $view,
    $locationContext,
    $queueWorkflow,
);
$staffHome = new StaffHomeController(
    $authorization,
    static fn(): int => count($locations->allActive()),
);
$admin = new AdminController($authorization, $locations, $assignments, $eligibility,
    new LocationAdministrationService($database, $locations, $assignments, new AdminAuditRepository($database), $eligibility), new AdminView());
$doctor = new DoctorController($authorization, $locationContext, new ProviderQueueScope($authorization, $assignments, $database),
    new DoctorQueueRepository($database), new SchedulerPersistenceService($database, $queueEntries, new SchedulerStateRepository($database)),
    $queueWorkflow, new DoctorView());
$pendingAdmin = new PendingAdminController($authorization,$locationContext,new PendingAdminRepository($database),
    new PendingPatientWorkflowService($database,new PublicIntakeRepository($database),$queueEntries,new OpenEmrPatientCreator()),new IntakeValidator(),new PendingAdminView());
$asc = new AscController($authorization, $locationContext, new AscQueueRepository($database), new AscView());
$providerScope = new ProviderQueueScope($authorization, $assignments, $database);
$asr = new AsrController($authorization, $locationContext, $providerScope, new AsrService(new AsrRepository($database)), new AsrOdtGenerator(dirname(__DIR__, 2) . '/docs/asr.odt'));
$orTech = new OrTechController($authorization, $locationContext, new AsrService(new AsrRepository($database)), new OrTechDocxGenerator(dirname(__DIR__, 2) . '/docs/ortech.odt.docx'), new OrStaffNameRepository($database), new OrTechView(), new ProcedureCaseRateCatalog(dirname(__DIR__) . '/data/annexb-procedure-rates.json'), new OperativeTechniqueTemplateRepository($database));
$router = new Router($authorization, $secretary, $staffHome, $admin, new LocationSelectionController($locationContext), $doctor, $pendingAdmin, $asc, $asr, $orTech);

try {
    $response = $router->dispatch($request);
    $response->send();
} catch (Throwable $exception) {
    error_log('qsystem3 request failed: ' . $exception->getMessage());
    Response::text('The qsystem3 request could not be completed.', 500)->send();
}
