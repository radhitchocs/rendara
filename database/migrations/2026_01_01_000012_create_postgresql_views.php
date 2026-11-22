<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. v_monthly_revenue: total payments with verified status per month
        DB::statement("
            CREATE OR REPLACE VIEW v_monthly_revenue AS
            SELECT
                TO_CHAR(COALESCE(verified_at, created_at), 'YYYY-MM') AS month,
                COUNT(*) AS total_transactions,
                COALESCE(SUM(amount), 0)::numeric(12,2) AS total_revenue
            FROM payments
            WHERE status = 'verified'
            GROUP BY TO_CHAR(COALESCE(verified_at, created_at), 'YYYY-MM')
            ORDER BY month DESC;
        ");

        // 2. v_rental_balance: per rental: total + denda, terbayar verified, sisa
        DB::statement("
            CREATE OR REPLACE VIEW v_rental_balance AS
            SELECT
                r.id AS rental_id,
                r.booking_code,
                r.total_amount,
                COALESCE(pen.total_penalty, 0)::numeric(12,2) AS total_penalty,
                (r.total_amount + COALESCE(pen.total_penalty, 0))::numeric(12,2) AS grand_total,
                COALESCE(pay.total_paid, 0)::numeric(12,2) AS total_paid,
                ((r.total_amount + COALESCE(pen.total_penalty, 0)) - COALESCE(pay.total_paid, 0))::numeric(12,2) AS balance_due
            FROM rentals r
            LEFT JOIN (
                SELECT rental_id, SUM(amount) AS total_penalty
                FROM penalties
                GROUP BY rental_id
            ) pen ON pen.rental_id = r.id
            LEFT JOIN (
                SELECT rental_id, SUM(amount) AS total_paid
                FROM payments
                WHERE status = 'verified'
                GROUP BY rental_id
            ) pay ON pay.rental_id = r.id;
        ");
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_rental_balance');
        DB::statement('DROP VIEW IF EXISTS v_monthly_revenue');
    }
};
