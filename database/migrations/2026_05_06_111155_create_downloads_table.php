<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('downloads', function (Blueprint $table) {
            $table->id();
            $table->string('download_id', 36)->unique();
            $table->text('url');
            $table->string('title', 500);
            $table->string('format_id', 50);
            $table->enum('status', [
                'pending', 'starting', 'downloading', 'paused', 
                'completed', 'failed', 'cancelled'
            ])->default('pending');
            $table->integer('progress')->default(0);
            $table->bigInteger('total_size')->default(0);
            $table->bigInteger('downloaded_size')->default(0);
            $table->decimal('speed', 15, 2)->default(0);
            $table->integer('eta')->default(0);
            $table->string('file_path', 1000)->nullable();
            $table->string('save_path', 1000)->nullable();
            $table->timestamps();
            
            // Indexes for performance
            $table->index('download_id');
            $table->index('status');
            $table->index('created_at');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('downloads');
    }
};