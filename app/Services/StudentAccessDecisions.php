<?php namespace gesecole\Services;

use gesecole\Vars;
use Illuminate\Support\Facades\DB;

/** Append-only service decisions. A refusal by any service takes precedence. */
class StudentAccessDecisions
{
    public static function latestForStudent($studentId, $campusId, $year, $date)
    {
        $rows = DB::table('student_access_decisions as d')
            ->join('student_access_services as s', 's.id', '=', 'd.id_service')
            ->where('d.id_eleve', '=', $studentId)
            ->where('d.id_campus', '=', $campusId)
            ->where('s.id_campus', '=', $campusId)
            ->whereRaw("REPLACE(d.annee_scolaire, ' ', '') = ?", array(str_replace(' ', '', $year)))
            ->where('d.created_at', '<', date('Y-m-d', strtotime($date.' +1 day')))
            ->orderBy('d.created_at', 'desc')->orderBy('d.id', 'desc')
            ->select('d.*', 's.nom as service_nom')->get();
        $latest = self::latestByService($rows);
        return self::applyLegacyValidity($latest, $date);
    }

    public static function applyLegacyValidity($latest, $date)
    {
        foreach ($latest as $row) {
            if ((int) $row->decision === Vars::DECISION_ALLOW &&
                ((isset($row->valid_from) && $date < $row->valid_from) ||
                 (isset($row->valid_until) && $date > $row->valid_until) ||
                 (isset($row->moratorium_due) && $date > $row->moratorium_due))) {
                $row->decision = Vars::DECISION_DENY;
                $row->motif .= ' (autorisation hors delai)';
            }
            if ((int) $row->decision === Vars::DECISION_ALLOW && $row->legacy_start && $row->legacy_end &&
                ($date < $row->legacy_start || $date > $row->legacy_end)) {
                $row->decision = Vars::DECISION_DENY;
                $row->motif .= ' (autorisation historique hors periode)';
            }
        }
        return $latest;
    }

    public static function latestByService($rows)
    {
        $latest = array();
        foreach ($rows as $row) {
            if (!isset($latest[$row->id_service])) {
                $latest[$row->id_service] = $row;
            }
        }
        return array_values($latest);
    }

    public static function aggregate($rows)
    {
        $allowed = false;
        foreach ($rows as $row) {
            if ((int) $row->decision === Vars::DECISION_DENY) {
                return Vars::DECISION_DENY;
            }
            if ((int) $row->decision === Vars::DECISION_ALLOW) {
                $allowed = true;
            }
        }
        return $allowed ? Vars::DECISION_ALLOW : Vars::DECISION_UNSET;
    }
}

