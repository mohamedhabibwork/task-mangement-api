<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(User::class,'created_by_id')->constrained();
            $table->foreignIdFor(User::class,'assigned_to_id')->nullable()->constrained();
            $table->string('title');
            $table->text('description');
            $table->string('status')->default('pending'); //  ['pending', 'in-progress', 'completed']
            $table->dateTimeTz('due_date')->nullable();
            $table->timestampTz('created_at')->useCurrent()->index();
            $table->timestampTz('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletesTz()->index();
            
            // Add indexes for better performance
            $table->index(['created_by_id', 'status']);
            $table->index(['assigned_to_id', 'status']);
            $table->index(['status', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
