<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('items', function (Blueprint $table) {
            if (!Schema::hasColumn('items', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->default(0)->after('id');
            }
        });

        // Populate existing items with the correct branch_id from their category
        DB::statement('UPDATE items i INNER JOIN item_categories c ON i.item_category_id = c.id SET i.branch_id = c.branch_id WHERE i.branch_id = 0');

        // Deduplicate any remaining duplicate items within the same branch by appending their ID to the name
        // so the unique constraint does not fail.
        $duplicates = DB::select('SELECT branch_id, name, COUNT(*) as count FROM items GROUP BY branch_id, name HAVING count > 1');
        foreach ($duplicates as $duplicate) {
            $items = DB::table('items')->where('branch_id', $duplicate->branch_id)->where('name', $duplicate->name)->get();
            // keep the first one as is, rename the rest
            $first = true;
            foreach ($items as $item) {
                if ($first) {
                    $first = false;
                    continue;
                }
                DB::table('items')->where('id', $item->id)->update(['name' => $item->name . ' (Duplicate ' . $item->id . ')']);
            }
        }

        $indexExists = count(DB::select("SHOW INDEXES FROM items WHERE Key_name = 'items_name_unique'")) > 0;

        Schema::table('items', function (Blueprint $table) use ($indexExists) {
            if ($indexExists) {
                $table->dropUnique('items_name_unique');
            }

            // Add composite unique index
            $table->unique(['branch_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropUnique(['branch_id', 'name']);
            $table->dropColumn('branch_id');
        });
    }
};
