<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->comment('Notes allow users to annotate associated entities, such as submissions.');
            $table->bigInteger('note_id')->autoIncrement();
            $table->bigInteger('assoc_type');
            $table->bigInteger('assoc_id');

            $table->bigInteger('user_id')->nullable();
            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('cascade');
            $table->index(['user_id'], 'notes_user_id');

            $table->datetime('date_created');
            $table->datetime('date_modified')->nullable();
            $table->text('contents')->nullable();
            $table->boolean('is_headnote')->default(false);

            $table->index(['assoc_type', 'assoc_id'], 'notes_assoc');
        });
    }
};
