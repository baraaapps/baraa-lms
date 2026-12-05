<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Services\CertificateService;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    /** Show one certificate — its owner, a platform admin, or the course instructor. */
    public function show(Certificate $certificate)
    {
        $user = auth()->user();

        $isOwner = $user->id === $certificate->user_id;
        $isAdmin = method_exists($user, 'isAdmin') ? $user->isAdmin() : ($user->role ?? null) === 'admin';
        $isInstructor = $certificate->course
            && $user->id === $certificate->course->instructor_id;

        if (! $isOwner && ! $isAdmin && ! $isInstructor) {
            abort(403, 'لا تملك صلاحية عرض هذه الشهادة.');
        }

        $certificate->loadMissing(['user', 'course']);

        return view('certificates.show', compact('certificate'));
    }

    /** Public verification page: anyone with the code can check a certificate. */
    public function verify(string $code, CertificateService $service)
    {
        $certificate = $service->verify($code);

        if ($certificate !== null) {
            $certificate->loadMissing(['user', 'course']);
        }

        return view('certificates.verify', [
            'certificate' => $certificate,
            'code' => strtoupper(trim($code)),
        ]);
    }
}
