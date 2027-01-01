<?php

namespace UksusoFF\WebtreesModules\Faces\Schema;

use Fisharebest\Webtrees\DB;

/**
 * webtrees 2.3 has no MigrationService any more.
 * New sites get the final table (schema 7) at once.
 * Sites from webtrees 2.2 already have it, migrated by version 2.7.x.
 */
class FacesTable
{
    public const NAME = 'media_faces';

    public static function create(): void
    {
        if (DB::hasTable(self::NAME)) {
            return;
        }

        $table = DB::table(
            name: self::NAME,
            columns: [
                DB::integer(name: 'f_id')->autoIncrement()->notNull(),
                DB::text(name: 'f_coordinates')->notNull(),
                DB::varchar(name: 'f_m_id', length: 20),
                DB::varchar(name: 'f_m_filename', length: 248),
                DB::integer(name: 'f_m_order')->default(0)->notNull(),
                DB::integer(name: 'f_m_tree'),
            ],
            primary_key: DB::primaryKey(columns: ['f_id']),
        );

        $connection = DB::connection();

        foreach ($connection->adaptor()->createTableSQL($table->withPrefix($connection->prefix())) as $statement) {
            $connection->exec($statement);
        }
    }
}
