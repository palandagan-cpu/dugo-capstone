<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DonorDocumentModel;
use App\Models\ScreeningSubmissionModel;

class DonorEnrichmentService
{
    private DonorDocumentModel $documents;
    private ScreeningSubmissionModel $screenings;

    public function __construct(
        ?DonorDocumentModel $documents = null,
        ?ScreeningSubmissionModel $screenings = null,
    ) {
        $this->documents = $documents ?? new DonorDocumentModel();
        $this->screenings = $screenings ?? new ScreeningSubmissionModel();
    }

    /**
     * Enrich donor profiles with documents and screening history.
     *
     * @param list<array<string, mixed>> $donors
     * @return list<array<string, mixed>>
     */
    public function withDocuments(array $donors): array
    {
        if ($donors === []) {
            return $donors;
        }

        $donorIds = array_map(fn ($d) => (int) $d['id'], $donors);
        $docsByDonor = $this->fetchDocuments($donorIds);
        $screeningsByDonor = $this->fetchScreenings($donorIds);

        foreach ($donors as &$donor) {
            $donorId = (int) $donor['id'];
            $donor['documents'] = $docsByDonor[$donorId] ?? [];
            $donor['has_gov_id'] = count(array_filter(
                $donor['documents'],
                fn (array $doc) => ($doc['document_type'] ?? '') === 'valid_id',
            )) > 0;
            $donor['latest_screening_result'] = $screeningsByDonor[$donorId] ?? null;
        }

        return $donors;
    }

    /**
     * Fetch documents for multiple donor profiles, grouped by donor profile ID.
     *
     * @param list<int> $donorIds
     * @return array<int, list<array<string, mixed>>> keyed by donor_profile_id
     */
    private function fetchDocuments(array $donorIds): array
    {
        $rows = $this->documents->whereIn('donor_profile_id', $donorIds)
            ->where('appointment_id', null)
            ->whereIn('status', ['submitted', 'approved'])
            ->orderBy('created_at', 'DESC')
            ->findAll();

        $grouped = [];
        foreach ($rows as $doc) {
            $grouped[(int) $doc['donor_profile_id']][] = $doc;
        }

        return $grouped;
    }

    /**
     * Fetch the latest screening submission for each donor, keyed by donor profile ID.
     *
     * @param list<int> $donorIds
     * @return array<int, string> donor_profile_id => result (eligible|deferred|needs_review)
     */
    private function fetchScreenings(array $donorIds): array
    {
        $rows = $this->screenings->whereIn('donor_profile_id', $donorIds)
            ->orderBy('submitted_at', 'DESC')
            ->findAll();

        $latest = [];
        foreach ($rows as $screening) {
            $donorId = (int) $screening['donor_profile_id'];
            if (! isset($latest[$donorId])) {
                $latest[$donorId] = (string) ($screening['result'] ?? 'needs_review');
            }
        }

        return $latest;
    }
}
