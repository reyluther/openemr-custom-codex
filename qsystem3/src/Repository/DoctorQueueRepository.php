<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use DateTimeImmutable;
use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\QueueState;

final class DoctorQueueRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database) {}

    public function dashboard(int $providerId, int $locationId): array
    {
        $counts = $this->database->fetchOne(
            "SELECT SUM(active=1 AND state='waiting') waiting, SUM(active=1 AND state='called') called,
             SUM(active=1 AND state='no_response') no_response, SUM(active=1 AND state='awaiting_lab_xray') awaiting_lab_xray,
             SUM(active=1 AND state='lab_xray_returned') lab_xray_returned,
             SUM(state='completed' AND DATE(completed_at)=CURRENT_DATE()) completed_today,
             SUM(state='sent_to_asc') sent_to_asc FROM qsystem3_queue_entries WHERE provider_id=? AND location_id=?",
            [$providerId, $locationId]
        ) ?? [];
        return array_map('intval', array_merge(['waiting'=>0,'called'=>0,'no_response'=>0,'awaiting_lab_xray'=>0,'lab_xray_returned'=>0,'completed_today'=>0,'sent_to_asc'=>0], $counts));
    }

    public function current(int $providerId, int $locationId): ?array
    {
        return $this->database->fetchOne($this->select() . " WHERE q.provider_id=? AND q.location_id=? AND q.active=1 AND q.state='called' LIMIT 1", [$providerId,$locationId]);
    }

    public function revision(int$providerId,int$locationId):string
    {
        $row=$this->database->fetchOne('SELECT COUNT(*) total,COALESCE(MAX(version),0) max_version,COALESCE(MAX(updated_at),\'\') changed FROM qsystem3_queue_entries WHERE provider_id=? AND location_id=?',[$providerId,$locationId])??[];
        return hash('sha256',(string)($row['total']??0).'|'.(string)($row['max_version']??0).'|'.(string)($row['changed']??''));
    }

    public function section(int $providerId, int $locationId, array $states, int $limit = 50): array
    {
        $states = array_values(array_intersect($states, QueueState::all()));
        if ($states === []) { return []; }
        $marks = implode(',', array_fill(0, count($states), '?'));
        return $this->database->fetchAll($this->select() . " WHERE q.provider_id=? AND q.location_id=? AND q.state IN ({$marks}) ORDER BY q.active DESC,CASE WHEN q.manual_position IS NULL THEN 1 ELSE 0 END,q.manual_position,q.enqueued_at,q.id LIMIT " . max(1,min(100,$limit)), array_merge([$providerId,$locationId],$states));
    }

    public function history(int $providerId, int $locationId, array $input): array
    {
        $where = ['q.provider_id=?','q.location_id=?']; $params=[$providerId,$locationId];
        $state=trim((string)($input['state']??'')); if ($state!=='') { if(!in_array($state,QueueState::all(),true)) throw new \InvalidArgumentException('Invalid history state.'); $where[]='e.to_state=?';$params[]=$state; }
        $event=trim((string)($input['event']??'')); if ($event!=='') { if(!preg_match('/^[a-z_]{2,64}$/',$event)) throw new \InvalidArgumentException('Invalid event filter.'); $where[]='e.event_type=?';$params[]=$event; }
        $date=trim((string)($input['date']??'')); if($date!==''){ $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);if(!$d||$d->format('Y-m-d')!==$date)throw new \InvalidArgumentException('Invalid history date.');$where[]='e.occurred_at>=? AND e.occurred_at<DATE_ADD(?,INTERVAL 1 DAY)';$params[]=$date;$params[]=$date; }
        $search=trim((string)($input['search']??''));if($search!==''){if(mb_strlen($search)>80||str_contains($search,'%')||str_contains($search,'_'))throw new \InvalidArgumentException('Invalid history search.');if(ctype_digit($search)){$where[]='q.patient_pid=?';$params[]=(int)$search;}elseif(mb_strlen($search)>=2){$where[]='q.display_name_snapshot LIKE ?';$params[]=$search.'%';}else throw new \InvalidArgumentException('History name search requires two characters.');}
        return $this->database->fetchAll('SELECT q.id,q.patient_pid,q.display_name_snapshot,e.from_state,e.to_state,e.event_type,e.reason,e.occurred_at
            FROM qsystem3_queue_events e JOIN qsystem3_queue_entries q ON q.id=e.queue_entry_id WHERE '.implode(' AND ',$where).' ORDER BY e.occurred_at DESC,e.id DESC LIMIT 100',$params);
    }

    private function select(): string
    {
        return 'SELECT q.id,q.patient_pid,q.display_name_snapshot,q.date_of_birth_snapshot,q.senior_snapshot,q.state,q.priority_class,q.manual_position,q.enqueued_at,q.lab_sent_at,q.lab_returned_at,q.completed_at,q.call_attempt_count,q.version,q.active,q.provider_id,q.location_id,TIMESTAMPDIFF(MINUTE,q.enqueued_at,NOW()) waiting_minutes FROM qsystem3_queue_entries q';
    }
}
