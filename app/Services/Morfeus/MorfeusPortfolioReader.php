<?php

namespace App\Services\Morfeus;

use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class MorfeusPortfolioReader
{
    /**
     * @return LazyCollection<int, object>
     */
    public function customers(Company $company): LazyCollection
    {
        return DB::connection($company->morfeus_connection)
            ->table('dbo.Ven_Cliente as customer')
            ->select([
                'customer.eCodigo as morfeus_id', 'customer.aCedRuc as identification',
                'customer.aNombre as name', 'customer.aRazonSocial as business_name',
                'customer.aDireccion as address', 'customer.aTelefono as phone',
                'customer.aCorreo as email', 'customer.dCupoCredito as credit_limit',
                'customer.eDiasCredito as credit_days', 'customer.eVendedor as morfeus_seller_id',
                'customer.bBloqueoCreditoVta as credit_blocked', 'customer.bVip as is_vip',
                'customer.aEstado as source_status',
            ])
            ->orderBy('customer.eCodigo')
            ->lazyById((int) config('morfeus.sync_chunk_size'), 'customer.eCodigo', 'morfeus_id');
    }

    /**
     * @return LazyCollection<int, object>
     */
    public function openInvoices(Company $company): LazyCollection
    {
        return DB::connection($company->morfeus_connection)
            ->table('dbo.Ven_CabFactura as invoice')
            ->select([
                'invoice.eIdDoc as morfeus_id', 'invoice.eCliente as morfeus_customer_id',
                'invoice.fFecha as issued_at', 'invoice.fFechaVencimiento as due_at',
                'invoice.dTotal as original_amount', 'invoice.dSaldo as current_balance',
                'invoice.ePtoVta as morfeus_point_of_sale_id', 'invoice.eVendedor as morfeus_seller_id',
                'invoice.aEstado as source_status',
            ])
            ->selectRaw('COALESCE(invoice.aSecuencia, CONVERT(varchar(50), invoice.eNumeroFactura)) as document_number')
            ->where('invoice.dSaldo', '>', 0)
            ->whereIn('invoice.aEstado', config('morfeus.open_receivable_statuses'))
            ->orderBy('invoice.eIdDoc')
            ->lazyById((int) config('morfeus.sync_chunk_size'), 'invoice.eIdDoc', 'morfeus_id');
    }
}
