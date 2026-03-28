// app/Http/Controllers/EvidenceController.php
namespace App\Http\Controllers;

use App\Http\Requests\StoreEvidenceRequest;
use App\Models\EvidenceSubmission;
use App\Models\StudentSelfAssessment;
use App\Models\SystemLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EvidenceController extends Controller
{
public function store(StoreEvidenceRequest $req, $period, $assessmentId)
{
$ass = StudentSelfAssessment::where('assessment_period_id', $period)
->where('id', $assessmentId)
->where('user_id', auth()->id())
->with('criteria')
->firstOrFail();

$this->authorize('create', [EvidenceSubmission::class, $ass]);

$file = $req->file('file');
$disk = 'public';
$path = $file->store("evidence/{$period}/{$ass->user_id}/{$ass->criteria_id}", $disk);

$checksum = hash('sha256', $file->getContent());

$evi = EvidenceSubmission::create([
'assessment_id' => $ass->id,
'assessment_period_id' => (int)$period,
'criteria_id' => $ass->criteria_id,
'user_id' => $ass->user_id,
'file_url' => $path,
'file_name' => $file->getClientOriginalName(),
'file_type' => $file->getClientMimeType(),
'file_size' => $file->getSize(),
'checksum' => $checksum,
'description' => $req->input('description'),
'is_primary' => (bool) $req->boolean('is_primary', false),
'status' => 'submitted',
'submitted_at' => now(),
]);

// Nếu set is_primary, bỏ primary ở file khác cùng assessment
if ($evi->is_primary) {
EvidenceSubmission::where('assessment_id', $ass->id)
->where('id','!=',$evi->id)
->update(['is_primary'=>false]);
}

SystemLog::create([
'user_id'=> auth()->id(),
'action' => 'evidence_upload',
'module' => 'assessment',
'description' => "Upload minh chứng #{$evi->id} cho assessment #{$ass->id}",
'ip_address' => $req->ip(),
'user_agent' => (string) $req->userAgent(),
'status' => 'success',
'created_at' => now(),
]);

return back()->with('ok','Đã tải lên minh chứng.');
}

public function destroy(Request $req, $period, $evidenceId)
{
$evi = EvidenceSubmission::findOrFail($evidenceId);
$this->authorize('delete', $evi);

// xoá file vật lý (nếu còn)
if ($evi->file_url && Storage::disk('public')->exists($evi->file_url)) {
Storage::disk('public')->delete($evi->file_url);
}
$evi->delete();

SystemLog::create([
'user_id'=> auth()->id(),
'action' => 'evidence_delete',
'module' => 'assessment',
'description' => "Xoá minh chứng #{$evi->id}",
'ip_address' => $req->ip(),
'user_agent' => (string) $req->userAgent(),
'status' => 'success',
'created_at' => now(),
]);

return back()->with('ok','Đã xoá minh chứng.');
}
}