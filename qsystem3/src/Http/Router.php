<?php

declare(strict_types=1);

namespace QSystem3\Http;

use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Controller\StaffHomeController;
use QSystem3\Controller\SecretaryController;
use QSystem3\Controller\AdminController;
use QSystem3\Controller\LocationSelectionController;
use QSystem3\Controller\DoctorController;
use QSystem3\Controller\PendingAdminController;
use QSystem3\Controller\AscController;
use QSystem3\Controller\AsrController;
use QSystem3\Controller\OrTechController;

final class Router
{
    public function __construct(
        private readonly AuthorizationInterface $authorization,
        private readonly ?SecretaryController $secretary = null,
        private readonly ?StaffHomeController $staffHome = null,
        private readonly ?AdminController $admin = null,
        private readonly ?LocationSelectionController $locationSelection = null,
        private readonly ?DoctorController $doctor = null,
        private readonly ?PendingAdminController $pendingAdmin = null,
        private readonly ?AscController $asc = null,
        private readonly ?AsrController $asr = null,
        private readonly ?OrTechController $orTech = null,
    ) {
    }

    public function dispatch(Request $request): Response
    {
        $controller = $this->staffHome ?? new StaffHomeController($this->authorization);

        if (in_array($request->path, ['/qsystem3/', '/qsystem3/index.php', '/qsystem3/public/index.php'], true)) {
            return $controller->index($request);
        }

        $secretaryRoutes = [
            '/qsystem3/secretary' => 'dashboard',
            '/qsystem3/secretary/' => 'dashboard',
            '/qsystem3/secretary/queues' => 'queues',
            '/qsystem3/secretary/pending' => 'pending',
            '/qsystem3/secretary/patients' => 'patients',
            '/qsystem3/secretary/patient-summary' => 'patientSummary',
            '/qsystem3/secretary/return-lab' => 'returnLab',
            '/qsystem3/secretary/revision' => 'revision',
        ];
        if (isset($secretaryRoutes[$request->path])) {
            if ($this->secretary === null) {
                return Response::text('qsystem3 secretary service is unavailable.', 503);
            }
            return $this->secretary->{$secretaryRoutes[$request->path]}($request);
        }

        if ($request->path === '/qsystem3/location/select') {
            return $this->locationSelection?->select($request) ?? Response::text('qsystem3 location service is unavailable.', 503);
        }
        $adminRoutes = [
            '/qsystem3/admin/locations' => 'index',
            '/qsystem3/admin/locations/create' => 'createLocation',
            '/qsystem3/admin/locations/update' => 'updateLocation',
            '/qsystem3/admin/assignments/create' => 'assign',
            '/qsystem3/admin/assignments/deactivate' => 'deactivate',
        ];
        if (isset($adminRoutes[$request->path])) {
            return $this->admin?->{$adminRoutes[$request->path]}($request) ?? Response::text('qsystem3 administration is unavailable.', 503);
        }
        $doctorRoutes = [
            '/qsystem3/doctor'=>'dashboard','/qsystem3/doctor/'=>'dashboard','/qsystem3/doctor/queue'=>'dashboard',
            '/qsystem3/doctor/history'=>'history','/qsystem3/doctor/revision'=>'revision','/qsystem3/doctor/call-next'=>'callNext','/qsystem3/doctor/no-response'=>'noResponse',
            '/qsystem3/doctor/requeue'=>'requeue','/qsystem3/doctor/reorder'=>'reorder','/qsystem3/doctor/send-lab'=>'sendLab','/qsystem3/doctor/complete'=>'complete',
            '/qsystem3/doctor/send-asc'=>'sendAsc','/qsystem3/doctor/patient-record'=>'patientRecord',
        ];
        if(isset($doctorRoutes[$request->path]))return $this->doctor?->{$doctorRoutes[$request->path]}($request)??Response::text('qsystem3 provider service is unavailable.',503);
        if($request->path==='/qsystem3/doctor/asr')return $this->asr?->doctor($request)??Response::text('qsystem3 ASR service is unavailable.',503);
        $pendingRoutes=['/qsystem3/secretary/pending-admin'=>'list','/qsystem3/secretary/pending-review'=>'review','/qsystem3/secretary/pending-edit'=>'edit','/qsystem3/secretary/pending-resolve'=>'resolve'];
        if(isset($pendingRoutes[$request->path]))return $this->pendingAdmin?->{$pendingRoutes[$request->path]}($request)??Response::text('qsystem3 pending service is unavailable.',503);
        if($request->path==='/qsystem3/secretary/asr')return $this->asr?->secretary($request)??Response::text('qsystem3 ASR service is unavailable.',503);
        $ascRoutes=['/qsystem3/asc'=>'dashboard','/qsystem3/asc/'=>'dashboard','/qsystem3/asc/revision'=>'revision'];
        if(isset($ascRoutes[$request->path]))return $this->asc?->{$ascRoutes[$request->path]}($request)??Response::text('qsystem3 ASC service is unavailable.',503);
        if($request->path==='/qsystem3/asc/or-tech')return $this->orTech?->asc($request)??Response::text('qsystem3 OR Tech service is unavailable.',503);
        if($request->path==='/qsystem3/asc/procedures')return $this->orTech?->procedures($request)??Response::text('qsystem3 procedure search is unavailable.',503);
        if($request->path==='/qsystem3/asc/or-staff/delete')return $this->orTech?->deleteOrStaffName($request)??Response::text('qsystem3 OR staff service is unavailable.',503);
        if($request->path==='/qsystem3/asc/anesthesiologists/delete')return $this->orTech?->deleteAnesthesiologistName($request)??Response::text('qsystem3 anesthesiologist service is unavailable.',503);
        if($request->path==='/qsystem3/asc/operative-techniques/save')return $this->orTech?->saveOperativeTechnique($request)??Response::text('qsystem3 operative technique service is unavailable.',503);
        if($request->path==='/qsystem3/asc/operative-techniques/delete')return $this->orTech?->deleteOperativeTechnique($request)??Response::text('qsystem3 operative technique service is unavailable.',503);

        return Response::text('qsystem3 route not found.', 404);
    }
}
