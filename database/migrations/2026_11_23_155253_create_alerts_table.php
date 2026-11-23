
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->decimal('target_price', 18, 8);

            $table->string('direction', 10);
            $table->string('status', 20)->default('active');

            $table->timestamp('triggered_at')->nullable();
            $table->timestamp('sent_at')->nullable();

            $table->timestamps();

            $table->index(
                ['status', 'direction', 'target_price', 'id'],
                'alerts_matching_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
