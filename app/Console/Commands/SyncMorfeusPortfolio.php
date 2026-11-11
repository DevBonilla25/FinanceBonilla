<?php

namespace App\Console\Commands;

use App\Enums\DocumentType;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ReceivableDocument;
use App\Models\SyncRun;
use App\Services\Morfeus\MorfeusPortfolioReader;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('morfeus:sync-portfolio {company? : Codigo local de la empresa}')]
#[Description('Sincroniza clientes y cartera abierta desde Morfeus en modo lectura')]
class SyncMorfeusPortfolio extends Command
{
    public function handle(MorfeusPortfolioReader $reader): int
    {
        $companyCode = $this->argument('company') ?: config('morfeus.active_company_code');
        $company = Company::query()->where('code', $companyCode)->where('is_active', true)->first();

        if (! $company) {
            $this->error('No existe una empresa activa con codigo ['.$companyCode.'].');

            return self::FAILURE;
        }

        $syncRun = SyncRun::query()->create([
            'company_id' => $company->id,
            'type' => 'portfolio',
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $customerCount = $this->syncCustomers($company, $reader);
            $documentCount = $this->syncDocuments($company, $reader);
            $syncRun->update([
                'status' => 'completed',
                'finished_at' => now(),
                'customers_processed' => $customerCount,
                'documents_processed' => $documentCount,
            ]);
            $company->update(['last_synced_at' => now()]);
            $this->info('Sincronizacion completada: '.$customerCount.' clientes y '.$documentCount.' facturas.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $syncRun->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error_message' => $exception->getMessage(),
            ]);
            $this->error('La sincronizacion fallo. Revise el registro de la aplicacion.');

            return self::FAILURE;
        }
    }

    private function syncCustomers(Company $company, MorfeusPortfolioReader $reader): int
    {
        $count = 0;

        foreach ($reader->customers($company) as $source) {
            Customer::query()->updateOrCreate(
                ['company_id' => $company->id, 'morfeus_id' => $source->morfeus_id],
                [
                    'identification' => $source->identification,
                    'name' => $source->name ?: $source->business_name ?: 'Cliente '.$source->morfeus_id,
                    'business_name' => $source->business_name,
                    'address' => $source->address,
                    'phone' => $source->phone,
                    'email' => $source->email,
                    'credit_limit' => $source->credit_limit ?? 0,
                    'credit_days' => $source->credit_days ?? 0,
                    'morfeus_seller_id' => $source->morfeus_seller_id,
                    'credit_blocked' => (bool) $source->credit_blocked,
                    'is_vip' => (bool) $source->is_vip,
                    'source_status' => $source->source_status,
                    'synced_at' => now(),
                ],
            );
            $count++;
        }

        return $count;
    }

    private function syncDocuments(Company $company, MorfeusPortfolioReader $reader): int
    {
        $count = 0;

        foreach ($reader->openInvoices($company) as $source) {
            $customerId = Customer::query()
                ->where('company_id', $company->id)
                ->where('morfeus_id', $source->morfeus_customer_id)
                ->value('id');

            if (! $customerId) {
                continue;
            }

            ReceivableDocument::query()->updateOrCreate(
                ['company_id' => $company->id, 'source_type' => DocumentType::Invoice, 'morfeus_id' => $source->morfeus_id],
                [
                    'customer_id' => $customerId,
                    'document_number' => $source->document_number,
                    'issued_at' => $source->issued_at,
                    'due_at' => $source->due_at ?: $source->issued_at,
                    'original_amount' => $source->original_amount ?? 0,
                    'current_balance' => $source->current_balance ?? 0,
                    'morfeus_point_of_sale_id' => $source->morfeus_point_of_sale_id,
                    'morfeus_seller_id' => $source->morfeus_seller_id,
                    'source_status' => $source->source_status,
                    'synced_at' => now(),
                ],
            );
            $count++;
        }

        return $count;
    }
}
