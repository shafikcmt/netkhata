<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->unsignedInteger('max_customers')->nullable();
            $t->unsignedBigInteger('monthly_fee');
            $t->timestamps();
        });

        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('subdomain', 30)->unique();
            $t->foreignId('plan_id')->nullable()->constrained();
            $t->string('phone', 20)->nullable();
            $t->string('address')->nullable();
            $t->string('status', 20)->default('active');
            $t->unsignedTinyInteger('grace_days')->default(3);
            $t->boolean('auto_suspend')->default(true);
            $t->text('bkash')->nullable();
            $t->text('sms')->nullable();
            $t->timestamps();
        });

        Schema::create('company_fees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('period', 7);
            $t->unsignedBigInteger('amount');
            $t->date('paid_on');
            $t->string('note')->nullable();
            $t->timestamps();
        });

        $tenant = function (string $name, Closure $columns) {
            Schema::create($name, function (Blueprint $t) use ($columns) {
                $t->id();
                $t->foreignId('company_id')->constrained()->cascadeOnDelete();
                $columns($t);
                $t->timestamps();
            });
        };

        $tenant('zones', function (Blueprint $t) {
            $t->string('name');
            $t->unique(['company_id', 'name']);
        });

        $tenant('packages', function (Blueprint $t) {
            $t->string('name');
            $t->unsignedInteger('speed_mbps');
            $t->unsignedBigInteger('price');
            $t->unique(['company_id', 'name']);
        });

        $tenant('routers', function (Blueprint $t) {
            $t->string('name');
            $t->string('mode', 20);
            $t->string('host')->nullable();
            $t->unsignedInteger('port')->nullable();
            $t->string('username')->nullable();
            $t->text('password')->nullable();
            $t->boolean('use_tls')->default(false);
            $t->unique(['company_id', 'name']);
        });

        $tenant('customers', function (Blueprint $t) {
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('package_id')->constrained();
            $t->foreignId('router_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('phone', 20);
            $t->string('address')->nullable();
            $t->string('pppoe_username')->nullable();
            $t->unsignedTinyInteger('billing_day')->default(10);
            $t->string('line_status', 20)->default('active');
            $t->boolean('active')->default(true);
            $t->unique(['router_id', 'pppoe_username']);
            $t->unique(['company_id', 'phone']);
        });

        $tenant('invoices', function (Blueprint $t) {
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('period', 7);
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('paid')->default(0);
            $t->date('due_date');
            $t->unique(['customer_id', 'period']);
            $t->index(['company_id', 'period']);
        });

        $tenant('payments', function (Blueprint $t) {
            // Money records are never removed with a customer.
            $t->foreignId('customer_id')->constrained();
            $t->unsignedBigInteger('amount');
            $t->string('method', 20);
            $t->string('status', 20);
            $t->string('trx_id', 50)->nullable();
            $t->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('received_at');
            $t->string('note')->nullable();
            $t->unique(['company_id', 'method', 'trx_id']);
            $t->index(['company_id', 'received_at']);
        });

        $tenant('online_payments', function (Blueprint $t) {
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('gateway_payment_id')->unique();
            $t->unsignedBigInteger('amount');
            $t->string('status', 20);
        });

        $tenant('expenses', function (Blueprint $t) {
            $t->string('category');
            $t->unsignedBigInteger('amount');
            $t->date('spent_on');
            $t->string('note')->nullable();
        });

        $tenant('line_tasks', function (Blueprint $t) {
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('target', 20);
            $t->string('state', 20)->index();
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->string('last_error')->nullable();
            $t->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('done_at')->nullable();
        });

        $tenant('complaints', function (Blueprint $t) {
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20);
            $t->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $t->text('message');
            $t->string('status', 20)->default('open');
            $t->text('reply')->nullable();
        });

        $tenant('sms_logs', function (Blueprint $t) {
            $t->string('phone', 20);
            $t->text('message');
            $t->string('status', 20);
            $t->string('error')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['sms_logs', 'complaints', 'line_tasks', 'expenses', 'online_payments', 'payments', 'invoices',
            'customers', 'routers', 'packages', 'zones', 'company_fees', 'companies', 'plans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
