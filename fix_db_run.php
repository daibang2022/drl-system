use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

$table = 'student_self_assessments';

// 1. Add Note
if (!Schema::hasColumn($table, 'note')) {
echo "Adding note column...\n";
try {
Schema::table($table, function (Blueprint $table) {
$table->text('note')->nullable();
});
echo "Added note column.\n";
} catch (\Exception $e) { echo "Error adding note: " . $e->getMessage() . "\n"; }
} else {
echo "Note column exists.\n";
}

// 2. Add Quantity
if (!Schema::hasColumn($table, 'quantity')) {
echo "Adding quantity column...\n";
try {
Schema::table($table, function (Blueprint $table) {
$table->integer('quantity')->nullable();
});
echo "Added quantity column.\n";
} catch (\Exception $e) { echo "Error adding quantity: " . $e->getMessage() . "\n"; }
} else {
echo "Quantity column exists.\n";
}

// 3. Modify Score Type (MySQL only check)
try {
$driver = DB::connection()->getDriverName(); // connection() helper often safer
if ($driver === 'mysql') {
echo "Attempting to change score types to DOUBLE on MySQL...\n";
$cols = ['self_score', 'chi_doan_score', 'lien_chi_score', 'doan_truong_score', 'system_score'];
foreach($cols as $c) {
DB::statement("ALTER TABLE $table MODIFY $c DOUBLE NULL DEFAULT 0");
}
echo "Score types updated.\n";
} else {
echo "Driver is $driver. Skipping raw SQL type modification (requires manual handle for SQLite if needed).\n";
}
} catch (\Exception $e) {
echo "Type modification error: " . $e->getMessage() . "\n";
}
exit();
?>