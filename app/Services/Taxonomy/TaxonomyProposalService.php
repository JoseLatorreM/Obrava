<?php

namespace App\Services\Taxonomy;

use App\Enums\TaxonomyProposalStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\TaxonomyProposal;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\TaxonomyV43;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Flujo humano de las propuestas de categoría: aprobar, rechazar, corregir
 * y aplicar. La clasificación vive en TaxonomyProposalClassifier.
 */
final class TaxonomyProposalService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function approve(TaxonomyProposal $proposal, ?User $actor = null): TaxonomyProposal
    {
        if ($proposal->status === TaxonomyProposalStatus::Aplicada) {
            throw new RuntimeException('La propuesta ya fue aplicada.');
        }

        if ($proposal->proposed_code === null || TaxonomyV43::byCode($proposal->proposed_code) === null) {
            throw new RuntimeException('La propuesta no tiene una categoría V4.3 válida.');
        }

        $proposal->update([
            'status' => TaxonomyProposalStatus::Aprobada,
            'reviewed_by' => $actor?->id ?? auth()->id(),
            'reviewed_at' => now(),
        ]);

        $this->audit->log('taxonomy.approved', $proposal, after: [
            'code' => $proposal->proposed_code,
        ], actorId: $actor?->id);

        return $proposal->fresh();
    }

    public function reject(TaxonomyProposal $proposal, ?User $actor = null, ?string $reason = null): TaxonomyProposal
    {
        if ($proposal->status === TaxonomyProposalStatus::Aplicada) {
            throw new RuntimeException('No se puede rechazar una propuesta ya aplicada.');
        }

        $proposal->update([
            'status' => TaxonomyProposalStatus::Rechazada,
            'reviewed_by' => $actor?->id ?? auth()->id(),
            'reviewed_at' => now(),
            'reason' => $reason !== null && $reason !== '' ? mb_substr($reason, 0, 500) : $proposal->reason,
        ]);

        $this->audit->log('taxonomy.rejected', $proposal, reason: $reason, actorId: $actor?->id);

        return $proposal->fresh();
    }

    public function correct(TaxonomyProposal $proposal, string $code, ?User $actor = null): TaxonomyProposal
    {
        $node = TaxonomyV43::byCode($code);

        if ($node === null) {
            throw new RuntimeException('El código de categoría no existe en V4.3.');
        }

        $proposal->update([
            'proposed_code' => $code,
            'proposed_path' => (string) $node['path'],
            'method' => 'manual',
            'confidence' => 100,
            'reason' => 'Corrección manual de categoría.',
            'status' => TaxonomyProposalStatus::Pendiente,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'applied_at' => null,
        ]);

        $this->audit->log('taxonomy.corrected', $proposal, after: [
            'code' => $code,
            'path' => (string) $node['path'],
        ], actorId: $actor?->id);

        return $proposal->fresh();
    }

    public function apply(TaxonomyProposal $proposal, ?User $actor = null): TaxonomyProposal
    {
        if ($proposal->status !== TaxonomyProposalStatus::Aprobada) {
            throw new RuntimeException('Primero aprueba la propuesta antes de aplicarla.');
        }

        $node = TaxonomyV43::byCode((string) $proposal->proposed_code);

        if ($node === null) {
            throw new RuntimeException('La categoría propuesta no existe en V4.3.');
        }

        return DB::transaction(function () use ($proposal, $node, $actor): TaxonomyProposal {
            $product = Product::query()->with('category:id,taxonomy_code')->find($proposal->product_id);

            if (! $product) {
                throw new RuntimeException('El producto de la propuesta ya no existe.');
            }

            if ($product->category !== null && $product->category->taxonomy_code !== null) {
                throw new RuntimeException('El producto ya tiene una categoría V4.3.');
            }

            $category = Category::query()->where('taxonomy_code', $node['code'])->first();

            if (! $category) {
                throw new RuntimeException('La categoría destino no existe en el panel.');
            }

            $before = ['category_id' => $product->category_id];

            Product::query()->whereKey($product->id)->update(['category_id' => $category->id]);

            $proposal->update([
                'status' => TaxonomyProposalStatus::Aplicada,
                'applied_at' => now(),
            ]);

            $this->audit->log('taxonomy.applied', $proposal, before: $before, after: [
                'category_id' => $category->id,
                'code' => $node['code'],
            ], actorId: $actor?->id);

            return $proposal->fresh();
        });
    }

    /**
     * @return array{applied: int, failed: int}
     */
    public function applyApproved(int $limit = 0, ?User $actor = null): array
    {
        $query = TaxonomyProposal::query()->approved()->orderBy('id');

        if ($limit > 0) {
            $query->limit($limit);
        }

        $applied = 0;
        $failed = 0;

        foreach ($query->get() as $proposal) {
            try {
                $this->apply($proposal, $actor);
                $applied++;
            } catch (Throwable $exception) {
                $failed++;
                Log::warning('taxonomy.apply_failed', [
                    'proposal_id' => $proposal->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return ['applied' => $applied, 'failed' => $failed];
    }
}
