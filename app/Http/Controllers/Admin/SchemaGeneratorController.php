<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchemaGeneratorController extends Controller
{
    public function index()
    {
        return view('admin-views.schema-generator', [
            'generated_sql' => null
        ]);
    }

    // Generate FULL schema for ENTIRE database
    public function generateFull()
    {
        $dbName = DB::connection()->getDatabaseName();
        $key = "Tables_in_" . $dbName;

        // Get all tables
        $tables = DB::select("SHOW TABLES");

        $schema = "-- Complete Database Schema Export\n";
        $schema .= "-- Database: $dbName\n\n";

        foreach ($tables as $t) {
            $table = $t->$key;

            // SHOW CREATE TABLE
            $create = DB::select("SHOW CREATE TABLE `$table`")[0]->{'Create Table'};

            $schema .= $create . ";\n\n";
        }

        return view('admin-views.schema-generator', [
            'generated_sql' => $schema
        ]);
    }
    
    public function generateSchemaUpdate()
    {
        $src = DB::connection('db_source'); // DEV
        $tgt = DB::connection('db_target'); // QA

        $srcDB = $src->getDatabaseName();
        $tgtDB = $tgt->getDatabaseName();

        $srcKey = "Tables_in_" . $srcDB;
        $tgtKey = "Tables_in_" . $tgtDB;

        $srcTables = $src->select("SHOW TABLES");
        $tgtTables = $tgt->select("SHOW TABLES");

        $sql = "-- AUTO-GENERATED SCHEMA UPDATE SQL (SOURCE → TARGET)\n\n";

        // -------------------------------------
        // 1. CREATE MISSING TABLES
        // -------------------------------------
        foreach ($srcTables as $t) {
            $table = $t->$srcKey;

            $exists = collect($tgtTables)->contains(fn($x) => $x->$tgtKey === $table);

            if (!$exists) {
                $create = $src->select("SHOW CREATE TABLE `$table`")[0]->{'Create Table'};
                $sql .= "$create;\n\n";
            }
        }

        // -------------------------------------
        // 2. COLUMN-LEVEL DIFFS
        // -------------------------------------
        foreach ($srcTables as $t) {
            $table = $t->$srcKey;

            if (!collect($tgtTables)->contains(fn($x) => $x->$tgtKey === $table)) continue;

            $srcCols = $src->select("SHOW COLUMNS FROM `$table`");
            $tgtCols = $tgt->select("SHOW COLUMNS FROM `$table`");

            $srcNames = array_column($srcCols, 'Field');
            $tgtNames = array_column($tgtCols, 'Field');

            // A) ADD missing columns
            foreach ($srcCols as $col) {
                if (!in_array($col->Field, $tgtNames)) {
                    $sql .= "ALTER TABLE `$table` ADD `$col->Field` $col->Type";
                    if ($col->Null == "NO") $sql .= " NOT NULL";
                    if ($col->Default !== null) $sql .= " DEFAULT '{$col->Default}'";
                    $sql .= ";\n";
                }
            }

            // B) MODIFY changed columns
            foreach ($srcCols as $sCol) {
                foreach ($tgtCols as $tCol) {
                    if ($sCol->Field == $tCol->Field) {

                        if ($sCol->Type != $tCol->Type ||
                            $sCol->Null != $tCol->Null ||
                            $sCol->Default != $tCol->Default) {

                            $sql .= "ALTER TABLE `$table` MODIFY `$sCol->Field` $sCol->Type";

                            if ($sCol->Null == "NO") $sql .= " NOT NULL";
                            if ($sCol->Default !== null) $sql .= " DEFAULT '{$sCol->Default}'";

                            $sql .= ";\n";
                        }
                    }
                }
            }

            // C) DROP columns not in source
            foreach ($tgtCols as $col) {
                if (!in_array($col->Field, $srcNames)) {
                    $sql .= "ALTER TABLE `$table` DROP COLUMN `$col->Field`;\n";
                }
            }

            $sql .= "\n";
        }

        // -------------------------------------
        // 3. PRIMARY KEYS, INDEXES, UNIQUE KEYS
        // -------------------------------------
        foreach ($srcTables as $t) {
            $table = $t->$srcKey;

            $srcIndexes = $src->select("SHOW INDEX FROM `$table`");
            $tgtIndexes = $tgt->select("SHOW INDEX FROM `$table`");

            $srcIndexList = collect($srcIndexes)->map(fn($i) => $i->Key_name)->unique();
            $tgtIndexList = collect($tgtIndexes)->map(fn($i) => $i->Key_name)->unique();

            foreach ($srcIndexList as $idx) {
                if (!$tgtIndexList->contains($idx)) {
                    $sql .= "-- Index $idx is missing. Recreate manually if needed.\n";
                }
            }
        }

        return view('admin-views.schema-generator', [
            'generated_sql' => $sql
        ]);
    }


    // Download schema.sql
    public function download(Request $request)
    {
        $sql = $request->sql;

        return response($sql)
            ->header('Content-Type', 'text/plain')
            ->header('Content-Disposition', 'attachment; filename="schema.sql"');
    }
}
