<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BumdesUnit;
use App\Models\Complaint;
use App\Models\DevelopmentProject;
use App\Models\FamilyCard;
use App\Models\FinanceItem;
use App\Models\LetterRequest;
use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\PosyanduActivity;
use App\Models\Resident;
use App\Models\SurveyResponse;
use App\Models\TourismDestination;
use App\Models\TourismReservation;
use App\Models\Umkm;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('analytics.view') || $request->user()->isPlatformSuperAdmin(), 403);

        $lettersByStatus = LetterRequest::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $complaintsByCategory = Complaint::selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $financeSummary = [
            'budget' => (float) FinanceItem::sum('budget_amount'),
            'realization' => (float) FinanceItem::sum('realization_amount'),
        ];

        $modules = [
            'residents' => Resident::count(),
            'family_cards' => FamilyCard::count(),
            'letters_total' => LetterRequest::count(),
            'complaints_total' => Complaint::count(),
            'surveys_responses' => SurveyResponse::count(),
            'surveys_avg' => round((float) (SurveyResponse::avg('rating') ?? 0), 2),
            'development_projects' => DevelopmentProject::count(),
            'development_avg_progress' => round((float) (DevelopmentProject::avg('progress_percent') ?? 0)),
            'umkms' => Umkm::count(),
            'bumdes_units' => BumdesUnit::count(),
            'tourism_destinations' => TourismDestination::count(),
            'tourism_reservations' => TourismReservation::count(),
            'library_books' => LibraryBook::count(),
            'library_active_loans' => LibraryLoan::where('status', 'borrowed')->count(),
            'posyandu_activities' => PosyanduActivity::count(),
        ];

        return Inertia::render('Admin/Analytics/Index', [
            'modules' => $modules,
            'financeSummary' => $financeSummary,
            'lettersByStatus' => $lettersByStatus,
            'complaintsByCategory' => $complaintsByCategory,
        ]);
    }
}
