<?php

namespace App\Http\Controllers;

use App\Tds;
use App\Region;
use App\SalesTarget;
use App\TdsActivityLog;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use GuzzleHttp\Client;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use App\Mail\TdsAmountUpdated;
use DB;

class TradeDevController extends Controller
{
    private function getRegionDisplayName($region)
    {
        if (!$region) return 'N/A';
        
        $display = $region->region . ' - ' . $region->province;
        if ($region->district) {
            $display .= ' - ' . $region->district;
        }
        return $display;
    }

    public function index(Request $request)
    {
        $currentUserId = auth()->id();
        $currentMonth = Carbon::now()->format('Y-m');
        
        if (auth()->user()->role != 'Admin' 
            && checkUserPrivilege('tds', auth()->user()->id) != 'yes'
            && checkUserPrivilege('sales_performance', auth()->user()->id) != 'yes') {
            abort(403, 'Unauthorized access to TDS.');
        }
        
        if($currentUserId == 102)
        {
            $query = Tds::with(['user', 'region', 'employees'])
                ->where('status', 'Delivered');
            $userTarget = SalesTarget::where('month', $currentMonth)->first();
        } else {
            $query = Tds::with(['user', 'region', 'employees'])
                ->where('user_id', $currentUserId);
            $userTarget = SalesTarget::where('user_id', $currentUserId)->where('month', $currentMonth)->first();
        }

        if ($request->from && $request->to) {
            $query->whereBetween('date_of_registration', [$request->from . ' 00:00:00', $request->to . ' 23:59:59']);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->package) {
            $query->where('package_type', $request->package);
        }

        if ($request->program) {
            $query->where('program_type', $request->program);
        }
         // ⭐ MULTI LEAD GENERATOR FILTER ⭐
        if ($request->lead_generator && count($request->lead_generator) > 0) {
            $query->whereIn('lead_generator', $request->lead_generator);
        }
        
        $tdsRecords = $query->latest()->get(); 

        // if($currentUserId == 102)
        // {
        //     $userTarget = SalesTarget::where('month', $currentMonth)->first();
        // } else {
        //     $userTarget = SalesTarget::where('user_id', $currentUserId)->where('month', $currentMonth)->first();
        // }
       
        $monthlyTarget = $userTarget ? $userTarget->target_amount : 0;

        $actualSales = Tds::whereYear('date_of_registration', Carbon::now()->year)
            ->whereMonth('date_of_registration', Carbon::now()->month)
            ->where('user_id', $currentUserId)
            ->where('status', 'Delivered')
            ->sum('purchase_amount');

        $forDelivery = Tds::where('status', 'For Delivery')
            ->where('user_id', $currentUserId)
            ->count();

        $stats = [
            'monthly_target' => $monthlyTarget,
            'actual_sales' => $actualSales,
            'for_delivery' => $forDelivery,
            'gap_to_goal' => max(0, $monthlyTarget - $actualSales),
            'achievement_percentage' => $monthlyTarget > 0 ? round(($actualSales / $monthlyTarget) * 100, 2) : 0,
        ];

        $regions = Region::orderBy('region')
            ->orderBy('province')
            ->get();

        return view(
            'forms.tds.tdsModule',
            array(
                'header'  => 'tdsModule',
                'tdsRecords' => $tdsRecords,
                'stats' => $stats,
                'regions' => $regions,
            )
        );
    }

    public function show($id) {
        if (
            auth()->user()->role != 'Admin'
            && checkUserPrivilege('tds_records', auth()->user()->id) != 'yes'
        ) {
            abort(403, 'Unauthorized access to TDS Submission.');
        }

        $tds = Tds::with([
            'user:id,name',
            'region:id,region,province,district',
        ])->findOrFail($id);

        return view('forms.tds.partials.record-details', compact('tds'));
    }

    public function dashboard(Request $request)
    {
        $selectedYear = $request->input('year', date('Y'));
        $selectedRegion = $request->input('region', null);
        $selectedEmployee = $request->input('employee', null);

        $regions = Region::orderBy('region')
            ->orderBy('province')
            ->get();
        
        $query = Tds::with(['user', 'region'])
            // ->whereYear('date_of_registration', $selectedYear);  
            ->whereYear('delivery_date', $selectedYear);
        
        if ($selectedRegion) {
            $query->where('area', $selectedRegion);
        }
        
        if ($selectedEmployee) {
            $query->where('user_id', $selectedEmployee);
        }
        
        $records = $query->get();
        
        $userIds = $records->pluck('user_id')->unique();
        $totalTarget = 0;
        
        foreach ($userIds as $userId) {
            $employeeYearlyTarget = SalesTarget::where('user_id', $userId)
                ->whereYear('month', $selectedYear)
                ->sum('target_amount');
            
            $totalTarget += $employeeYearlyTarget;
        }
        
        $totalActual = $records->sum('purchase_amount');
        
        $achievementRate = $totalTarget > 0 ? ($totalActual / $totalTarget) * 100 : 0;
        $activeTds = $records->groupBy('user_id')->count();
        
        $overview = [
            'total_target' => $totalTarget,
            'total_actual' => $totalActual,
            'achievement_rate' => $achievementRate,
            'active_tds' => $activeTds,
        ];
        
        $regionData = [];
        $regionsToProcess = $selectedRegion 
            ? Region::where('id', $selectedRegion)->get() 
            : $regions;
        
        foreach ($regionsToProcess as $region) {
            $regionRecords = $records->where('area', $region->id);
            
            if ($selectedEmployee && $regionRecords->isEmpty()) {
                continue;
            }
            
            $regionKey = $this->getRegionDisplayName($region);
            $regionData[$regionKey] = $this->prepareRegionKPI($region, $regionRecords, $selectedYear, $selectedEmployee);
        }
        
        $chartData = $this->prepareChartData($records, $selectedYear, $userIds);

        if (auth()->user()->role != 'Admin' && checkUserPrivilege('sales_performance', auth()->user()->id) != 'yes') {
            abort(403, 'Unauthorized access to Sales Performance.');
        }

        return view(
            'forms.tds.dashboard',
            array(
                'header' => 'tdsDashboard',
                'overview' => $overview,
                'regionData' => $regionData,
                'regions' => $regions,
                'selectedYear' => $selectedYear,
                'selectedRegion' => $selectedRegion,
                'selectedEmployee' => $selectedEmployee,
                'chartData' => $chartData
            )
        );
    }

    public function getEmployees(Request $request)
    {
        $search = $request->input('search', '');
        $selectedYear = $request->input('year', date('Y'));
        $selectedRegion = $request->input('region', null);
        
        $query = DB::table('users')
            ->join('tds', 'users.id', '=', 'tds.user_id')
            ->leftJoin('employees', 'users.id', '=', 'employees.user_id')
            ->whereYear('tds.date_of_registration', $selectedYear)
            ->select('users.id', 'users.name', 'employees.employee_number')
            ->distinct();
        
        if ($selectedRegion) {
            $query->where('tds.area', $selectedRegion);
        }
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('users.name', 'LIKE', "%{$search}%")
                ->orWhere('employees.employee_number', 'LIKE', "%{$search}%");
            });
        }
        
        $employees = $query->orderBy('users.name')
            ->limit(20)
            ->get();
        
        $results = $employees->map(function($employee) {
            $displayText = $employee->name;
            if ($employee->employee_number) {
                $displayText = $employee->employee_number . ' - ' . $employee->name;
            }
            return [
                'id' => $employee->id,
                'text' => $displayText
            ];
        });
        
        return response()->json([
            'results' => $results
        ]);
    }

    public function getAllUsers(Request $request)
    {
        try {
            $search = $request->input('search', '');
            $page = $request->input('page', 1);
            $perPage = 20;
            
            $query = DB::table('users')
                ->leftJoin('employees', 'users.id', '=', 'employees.user_id')
                ->whereIn('employees.department_id', [3, 15])
                ->select(
                    'users.id',
                    'users.name',
                    'employees.employee_number',
                    'employees.original_date_hired'
                )
                ->orderBy('users.name');
            
            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('users.name', 'LIKE', "%{$search}%")
                    ->orWhere('employees.employee_number', 'LIKE', "%{$search}%");
                });
            }
            
            $total = $query->count();
            
            $users = $query->skip(($page - 1) * $perPage)
                        ->take($perPage)
                        ->get();
            
            $results = $users->map(function($user) {
                $displayText = $user->name;
                if ($user->employee_number) {
                    $displayText = $user->employee_number . ' - ' . $user->name;
                }
                return [
                    'id' => $user->id,
                    'text' => $displayText,
                    'original_date_hired' => $user->original_date_hired
                ];
            });
            
            return response()->json([
                'results' => $results,
                'total' => $total,
                'pagination' => [
                    'more' => ($page * $perPage) < $total
                ]
            ]);
            
        } catch (\Exception $e) {
            \Log::error('getAllUsers error: ' . $e->getMessage());
            
            return response()->json([
                'results' => [],
                'total' => 0,
                'error' => 'Failed to load users',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    private function prepareRegionKPI($region, $records, $year, $selectedEmployee = null)
    {
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthNumbers = [
            'Jan' => 1, 'Feb' => 2, 'Mar' => 3, 'Apr' => 4, 'May' => 5, 'Jun' => 6,
            'Jul' => 7, 'Aug' => 8, 'Sep' => 9, 'Oct' => 10, 'Nov' => 11, 'Dec' => 12
        ];
        
        $summary = [
            'monthly' => array_fill_keys($months, 0),
            'actual' => 0,
            'target' => 0,
            'achievement' => 0,
            'ad_monthly' => array_fill_keys($months, 0),
            'ad_actual' => 0,
            'ad_target' => 0,
            'dealer_monthly' => array_fill_keys($months, 0),
            'dealer_actual' => 0,
            'dealer_target' => 0,
        ];
        
        $employees = [];
        $userIds = $records->pluck('user_id')->unique();
        
        foreach ($userIds as $userId) {
            $user = \App\User::find($userId);
            if (!$user) continue;
            
            $userRecords = $records->where('user_id', $userId);
            
            $employeeYearlyTarget = SalesTarget::where('user_id', $userId)
                // ->whereYear('month', $year)
                ->sum('target_amount');
                
            $employeeYearlyTarget = $employeeYearlyTarget ?: 0;
            
            $employeeData = [
                'name' => $user->name,
                'monthly' => array_fill_keys($months, 0),
                'actual' => 0,
                'target' => $employeeYearlyTarget,
                'achievement' => 0,
                'ad_monthly' => array_fill_keys($months, 0),
                'ad_actual' => 0,
                'ad_target' => 1,
                'dealer_monthly' => array_fill_keys($months, 0),
                'dealer_actual' => 0,
                'dealer_target' => 40,
            ];
            
            foreach ($months as $month) {
                $monthNum = $monthNumbers[$month];
                $monthRecords = $userRecords->filter(function($record) use ($year, $monthNum) {
                    // $date = \Carbon\Carbon::parse($record->date_of_registration);
                    $date = \Carbon\Carbon::parse($record->delivery_date);
                    return $date->year == $year && $date->month == $monthNum;
                });
                
                $monthAmount = $monthRecords->sum('purchase_amount');
                $employeeData['monthly'][$month] = $monthAmount;
                $employeeData['actual'] += $monthAmount;
                
                $adCount = $monthRecords->whereIn('package_type', ['AD', 'MD'])->count();
                $dealerCount = $monthRecords->whereIn('package_type', ['D', 'EU'])->count();
                
                $employeeData['ad_monthly'][$month] = $adCount;
                $employeeData['ad_actual'] += $adCount;
                
                $employeeData['dealer_monthly'][$month] = $dealerCount;
                $employeeData['dealer_actual'] += $dealerCount;
                
                $summary['monthly'][$month] += $monthAmount;
                $summary['ad_monthly'][$month] += $adCount;
                $summary['dealer_monthly'][$month] += $dealerCount;
            }
            
            $employeeData['achievement'] = $employeeData['target'] > 0 
                ? ($employeeData['actual'] / $employeeData['target']) * 100 
                : 0;
            
            $employees[] = $employeeData;
            
            $summary['actual'] += $employeeData['actual'];
            $summary['target'] += $employeeData['target'];
            $summary['ad_actual'] += $employeeData['ad_actual'];
            $summary['ad_target'] += $employeeData['ad_target'];
            $summary['dealer_actual'] += $employeeData['dealer_actual'];
            $summary['dealer_target'] += $employeeData['dealer_target'];
        }
        
        $summary['achievement'] = $summary['target'] > 0 
            ? ($summary['actual'] / $summary['target']) * 100 
            : 0;
        
        return [
            'summary' => $summary,
            'employees' => $employees,
            'has_vacant' => false,
            'vacant_target' => 0,
        ];
    }

    // public function getEmployeeTarget(Request $request)
    // {
    //     $userId = $request->input('user_id');
    //     $month = $request->input('month');
        
    //     $target = SalesTarget::where('user_id', $userId)
    //         ->where('month', $month)
    //         ->first();
        
    //     return response()->json([
    //         // 'target_amount' => $target ? $target->target_amount : 200000,
    //         'notes' => $target ? $target->notes : '',
    //     ]);
    // }

    public function getEmployeeTarget(Request $request)
    {
        $target = SalesTarget::where('user_id', $request->user_id)
            ->where('month', $request->month)
            ->first();

        return response()->json([
            'target_amount' => $target ? $target->target_amount : null,
            'notes' => $target ? $target->notes : null,
        ]);
    }

    public function getExistingCustomers(Request $request)
    {
        try {
            $search = $request->input('search', '');

            $selectColumns = [
                DB::raw('MAX(id) as id'),
                'customer_name',
                'contact_no',
                'mother_maiden_name',
                'business_name',
                'business_type',
                DB::raw('MAX(created_at) as last_transaction'),
            ];

            $groupByColumns = [
                'customer_name',
                'contact_no',
                'mother_maiden_name',
                'business_name',
                'business_type',
            ];

            $query = DB::table('tds')
                ->select($selectColumns)
                ->where('status', '!=', 'Decline')
                ->whereNull('deleted_at')
                ->groupBy($groupByColumns)
                ->orderByDesc('last_transaction');

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('customer_name', 'LIKE', "%{$search}%")
                    ->orWhere('contact_no', 'LIKE', "%{$search}%")
                    ->orWhere('business_name', 'LIKE', "%{$search}%");
                });
            }

            $customers = $query->limit(50)->get();

            $results = $customers->map(function ($customer) {
                return [
                    'id'            => $customer->id,
                    'text'          => $customer->customer_name
                                    . ' - ' . $customer->business_name
                                    . ' (' . $customer->contact_no . ')',
                    'customer_name' => $customer->customer_name,
                    'contact_no'    => $customer->contact_no,
                    'mother_maiden_name' => $customer->mother_maiden_name,
                    'business_name' => $customer->business_name,
                    'business_type' => $customer->business_type,
                ];
            });

            return response()->json([
                'results' => $results
            ]);

        } catch (\Exception $e) {
            \Log::error('getExistingCustomers error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'results' => [],
                'error'   => 'Failed to load customers.',
                'message' => config('app.debug') ? $e->getMessage() : 'Server error.'
            ], 500);
        }
    }

    public function geocodeLocation(Request $request)
    {
        try {
            $request->validate([
                'barangay' => 'required|string',
                'city' => 'required|string',
                'province' => 'required|string',
            ]);

            $barangay = $request->input('barangay');
            $city = $request->input('city');
            $province = $request->input('province');
            
            $query = urlencode("{$barangay}, {$city}, {$province}, Philippines");
            $url = "https://nominatim.openstreetmap.org/search?q={$query}&format=json&limit=1&countrycodes=ph";
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'DealerRegistrationApp/1.0');
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($error) {
                \Log::error('Geocoding cURL error: ' . $error);
            }
            
            if ($httpCode == 200 && $response) {
                $data = json_decode($response, true);
                
                if (!empty($data)) {
                    return response()->json([
                        'success' => true,
                        'lat' => $data[0]['lat'],
                        'lng' => $data[0]['lon']
                    ]);
                }
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Location not found'
            ], 200);
            
        } catch (\Exception $e) {
            \Log::error('Geocoding error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Geocoding failed',
                'error' => config('app.debug') ? $e->getMessage() : 'Server error'
            ], 200);
        }
    }

    private function prepareChartData($records, $year, $userIds = null)
    {
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthNumbers = [
            'Jan' => 1, 'Feb' => 2, 'Mar' => 3, 'Apr' => 4, 'May' => 5, 'Jun' => 6,
            'Jul' => 7, 'Aug' => 8, 'Sep' => 9, 'Oct' => 10, 'Nov' => 11, 'Dec' => 12
        ];
        
        $monthly = array_fill_keys($months, 0);
        $monthlyTargets = array_fill_keys($months, 0);
        
        foreach ($months as $month) {
            $monthNum = $monthNumbers[$month];
            $monthRecords = $records->filter(function($record) use ($year, $monthNum) {
                $date = \Carbon\Carbon::parse($record->date_of_registration);
                return $date->year == $year && $date->month == $monthNum;
            });
            
            $monthly[$month] = $monthRecords->sum('purchase_amount');
            
            $monthString = $year . '-' . str_pad($monthNum, 2, '0', STR_PAD_LEFT);
            
            if ($userIds) {
                $monthlyTargets[$month] = SalesTarget::where('month', $monthString)
                    ->whereIn('user_id', $userIds)
                    ->sum('target_amount');
            } else {
                $monthlyTargets[$month] = SalesTarget::where('month', $monthString)
                    ->sum('target_amount');
            }
        }
        
        $packages = [
            'EU - End User' => $records->where('package_type', 'EU')->count(),
            'D - Dealer' => $records->where('package_type', 'D')->count(),
            'MD - Mega Dealer' => $records->where('package_type', 'MD')->count(),
            'AD - Area Distributor' => $records->where('package_type', 'AD')->count(),
        ];
        
        return [
            'monthly' => $monthly,
            'monthly_targets' => $monthlyTargets,
            'packages' => $packages,
        ];
    }

    public function dashboardExport(Request $request)
    {
        $selectedYear = $request->input('year', date('Y'));
        $selectedRegion = $request->input('region', null);
        $selectedEmployee = $request->input('employee', null); 
        
        $query = Tds::with(['user', 'region'])
            // ->whereYear('date_of_registration', $selectedYear);
            ->whereYear('delivery_date', $selectedYear);
        
        if ($selectedRegion) {
            $query->where('area', $selectedRegion);
        }
        
        if ($selectedEmployee) {
            $query->where('user_id', $selectedEmployee);
        }
        
        $records = $query->get();
        $regions = $selectedRegion 
            ? Region::where('id', $selectedRegion)->get() 
            : Region::orderBy('region')->orderBy('province')->get();
        
        $filename = 'tds_kpi_dashboard_' . $selectedYear;
        if ($selectedEmployee) {
            $user = \App\User::find($selectedEmployee);
            $filename .= '_' . str_replace(' ', '_', $user->name ?? 'employee');
        }
        $filename .= '_' . date('Y-m-d_His') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        foreach ($regions as $region) {
            $regionRecords = $records->where('area', $region->id);
            
            fputcsv($output, [$selectedYear . ' KPI for Trade Development Specialists']);
            
            $regionTitle = $this->getRegionDisplayName($region);
            fputcsv($output, [$regionTitle]);
            fputcsv($output, []);
            
            fputcsv($output, [
                'Employee Name', 'Metric',
                'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
                'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
                'Actual', 'Target', 'A/R'
            ]);
            
            $userIds = $regionRecords->pluck('user_id')->unique();
            
            foreach ($userIds as $userId) {
                $user = \App\User::find($userId);
                if (!$user) continue;
                
                $userRecords = $regionRecords->where('user_id', $userId);
                
                $employeeYearlyTarget = SalesTarget::where('user_id', $userId)
                    ->whereYear('month', $selectedYear)
                    ->sum('target_amount');
                
                $employeeYearlyTarget = $employeeYearlyTarget ?: 0;
                
                $phpRow = [$user->name, 'Php'];
                $total = 0;
                
                for ($m = 1; $m <= 12; $m++) {
                    $monthRecords = $userRecords->filter(function($record) use ($selectedYear, $m) {
                        $date = \Carbon\Carbon::parse($record->date_of_registration);
                        return $date->year == $selectedYear && $date->month == $m;
                    });
                    $amount = $monthRecords->sum('purchase_amount');
                    $phpRow[] = number_format($amount, 2);
                    $total += $amount;
                }
                
                $phpRow[] = number_format($total, 2);
                $phpRow[] = number_format($employeeYearlyTarget, 2);
                
                $achievement = $employeeYearlyTarget > 0 
                    ? ($total / $employeeYearlyTarget) * 100 
                    : 0;
                $phpRow[] = number_format($achievement, 2) . '%';
                
                fputcsv($output, $phpRow);
            }
            
            fputcsv($output, []);
            fputcsv($output, []);
        }
        
        fclose($output);
        exit;
    }
    
    public function create()
    {
        $users = User::all();
        $regions = Region::orderBy('region')->orderBy('province')->get();
        
        return view(
            'forms.tds.create',
            array(
                'header'  => 'tdsModule',
                'users' => $users,
                'regions' => $regions,
            )
        );
    }

    public function store(Request $request) {
        \Log::info('TDS Store:', $request->all());

        $validator = Validator::make($request->all(), [
            'date_registered' => 'required|date',
            'employee_name' => 'required|string|max:255',
            'area' => 'required|integer|exists:regions,id',
            'customer_type' => 'required|in:new,existing',
            'customer_name' => 'required|string|max:255',
            'contact_no' => 'required|string|regex:/^09[0-9]{9}$/',
            'mother_maiden_name' => 'required_if:customer_type,new|nullable|string|max:255',
            'location' => 'required|string|max:500',
            'business_image' => 'required|file|max:10240',
            'business_name' => 'required_unless:package_type,EU|nullable|string|max:255',
            'business_type' => 'required|string|max:255',
            'awarded_area' => 'nullable|string|max:255',
            'package_type' => 'required|in:EU,D,MD,AD',
            'purchase_amount' => 'required|numeric|min:0',
            'program_type' => 'nullable|in:Roadshow,Mini-Roadshow,Non-Roadshow',
            'program_area' => 'required_if:program_type,Roadshow,Mini-Roadshow|nullable|string|max:255',
            'lead_generator' => 'required|in:FB,Shopee,Gaz Lite Website,Events,Kaagapay,Referral,MFI,MD,PD,AD,D,Plant,Own Accounts,Packworks,Lazada',
            'lead_reference' => 'required_if:lead_generator,FB,Shopee,Gaz Lite Website,Packworks|nullable|string|max:500',
            'supplier_name' => 'nullable|string|max:255',
            'status' => 'required|in:Decline,Interested,For Delivery,Delivered',
            'timeline' => 'required_unless:status,Decline|date',
            'delivery_date' => 'nullable|date',
            'document_attachment' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'additional_notes' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ], [
            'package_type.in' => 'Package type must be EU, D, MD, or AD',
            'status.in' => 'Status must be Decline, Interested, For Delivery, or Delivered',
            'area.exists' => 'Selected area is invalid',
            'customer_type.required' => 'Customer type is required',
            'mother_maiden_name.required_if' => 'Mother maiden name is required for new customers',
            'program_area.required_if' => 'Program area is required for Roadshow and Mini-Roadshow',
            'location.required' => 'Business location is required',
            'business_image.required' => 'Business image is required',
            'business_image.image' => 'File must be an image',
            'business_image.mimes' => 'Image must be JPG, JPEG, or PNG',
            'business_image.max' => 'Image size must not exceed 10MB',
            'document_attachment.mimes' => 'Document must be a PDF, DOC, DOCX, JPG, JPEG, or PNG file',
            'document_attachment.max' => 'Document size must not exceed 5MB',
        ]);

        $validator->after(function ($validator) use ($request) {

            if (!empty($request->contact_no) && $request->customer_type === 'new') {
                $existingContact = Tds::where('status', '!=', 'Decline')
                    ->whereNull('deleted_at')
                    ->whereRaw("REPLACE(contact_no, ' ', '') = ?", [$request->contact_no])
                    ->exists();

                if ($existingContact) {
                    $validator->errors()->add(
                        'contact_no',
                        'This contact number already exists. Please select Existing Customer instead.'
                    );
                }
            }

            $customerName = trim((string) $request->customer_name);
            $motherMaidenName = trim((string) $request->mother_maiden_name);

            if ($customerName === '' || $motherMaidenName === '') {
                return;
            }

            $existingCustomer = Tds::where('status', '!=', 'Decline')
                ->whereNull('deleted_at')
                ->whereRaw('LOWER(TRIM(customer_name)) = ?', [strtolower($customerName)])
                ->whereRaw('LOWER(TRIM(mother_maiden_name)) = ?', [strtolower($motherMaidenName)])
                ->exists();

            if ($existingCustomer) {
                $validator->errors()->add(
                    'mother_maiden_name',
                    'This customer name and mother maiden name already exist. Please select Existing Customer instead.'
                );
            }

            if ($request->lead_generator === 'Packworks') {
                $ref = trim((string) $request->lead_reference);

                if ($ref !== '' && !ctype_digit($ref)) {
                    $validator->errors()->add(
                        'lead_reference',
                        'Reference number must be numeric only.'
                    );
                }

                if ($ref !== '') {
                    $exists = Tds::where('packworks_ref', $ref)
                        ->whereNull('deleted_at')
                        ->exists();
                    if ($exists) {
                        $validator->errors()->add(
                            'lead_reference',
                            'This Packworks reference number already exists.'
                        );
                    }
                }
            }
        });

        $validator->validate();

        DB::beginTransaction();
        try {
            $documentFileName = null;
            $businessImageFileName = null;
            
            if ($request->hasFile('document_attachment')) {
                $file = $request->file('document_attachment');
                $documentFileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                
                $documentPath = public_path('uploads/tds_documents');
                if (!file_exists($documentPath)) {
                    mkdir($documentPath, 0777, true);
                }
                
                $file->move($documentPath, $documentFileName);
            }

            if ($request->hasFile('business_image')) {
                $image = $request->file('business_image');
                $businessImageFileName = time() . '_business_' . uniqid() . '.' . $image->getClientOriginalExtension();
                
                $imagePath = public_path('uploads/tds_images');
                if (!file_exists($imagePath)) {
                    mkdir($imagePath, 0777, true);
                }
                
                $image->move($imagePath, $businessImageFileName);
            }

            $tds = Tds::create([
                'customer_type' => $request->customer_type,
                'date_of_registration' => $request->date_registered,
                'user_id' => auth()->id(),
                'area' => $request->area,
                'customer_name' => $request->customer_name,
                'contact_no' => $request->contact_no,
                'mother_maiden_name' => $request->mother_maiden_name,
                'location' => $request->location,
                'business_image' => $businessImageFileName,
                'business_name' => $request->business_name,
                'awarded_area' => $request->awarded_area,
                'business_type' => $request->business_type,
                'package_type' => $request->package_type,
                'purchase_amount' => $request->purchase_amount,
                'program_type' => $request->program_type,
                'program_area' => $request->program_area,
                'lead_generator' => $request->lead_generator,
                'lead_reference' => $request->lead_reference,
                'fb_name' => $request->fb_name,
                'supplier_name' => $request->supplier_name,
                'status' => $request->status,
                'timeline' => $request->timeline,
                'delivery_date' => $request->delivery_date,
                'document_attachment' => $documentFileName,
                'additional_notes' => $request->additional_notes,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'packworks_ref' => $request->lead_generator === 'Packworks' ? $request->lead_reference : null,
                'store_name' => $request->lead_generator === 'Packworks' ? $request->fb_name : null,
            ]);

            $tds->logActivity('created', [
                'customer_name' => $request->customer_name,
                'business_name' => $request->business_name,
                'location' => $request->location,
                'package_type' => $request->package_type,
                'purchase_amount' => $request->purchase_amount,
                'program_type' => $request->program_type,
                'status' => $request->status,
            ]);

            DB::commit();

            return redirect()->route('tds.tdsModule')
                ->with('success', 'Dealer registered successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            
            if (isset($documentFileName) && $documentFileName) {
                $docPath = public_path('uploads/tds_documents/' . $documentFileName);
                if (file_exists($docPath)) {
                    unlink($docPath);
                }
            }
            if (isset($businessImageFileName) && $businessImageFileName) {
                $imgPath = public_path('uploads/tds_images/' . $businessImageFileName);
                if (file_exists($imgPath)) {
                    unlink($imgPath);
                }
            }

            if (str_contains($e->getMessage(), '1062 Duplicate entry')) {
                if (str_contains($e->getMessage(), 'packworks_ref')) {
                    return redirect()->back()
                                     ->withInput()
                                     ->with('error', 'This Packworks reference number already exists. Please use a different reference number.');
                }
                return redirect()->back()
                                 ->withInput()
                                 ->with('error', 'A duplicate entry was detected. Please check your submission.');
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to register dealer: ' . $e->getMessage());
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $rules = [
            'status' => 'required|in:Decline,Interested,For Delivery,Delivered',
        ];
        
        if ($request->status === 'Delivered') {
            $rules['purchase_amount'] = 'required|numeric|min:0.01';
            $rules['delivery_date'] = 'required|date';
            $rules['proof_of_payment'] = 'required|file|mimes:jpg,jpeg,png,pdf|max:5120';
        }
        
        $validated = $request->validate($rules, [
            'purchase_amount.required' => 'Purchase amount is required when marking as Delivered',
            'purchase_amount.min' => 'Purchase amount must be greater than zero',
            'delivery_date.required' => 'Delivery date is required when marking as Delivered',
            'delivery_date.date' => 'Delivery date must be a valid date',
            'proof_of_payment.required' => 'Proof of payment is required when marking as Delivered',
            'proof_of_payment.mimes' => 'Proof of payment must be a JPG, PNG, or PDF file',
            'proof_of_payment.max' => 'Proof of payment size must not exceed 5MB',
        ]);

        DB::beginTransaction();
        try {
            $tds = Tds::findOrFail($id);
            $oldStatus = $tds->status;
            
            $updateData = [
                'status' => $request->status,
                // 'purchase_amount' => $request->purchase_amount,
                // 'supplier_name' => $request->supplier_name,
            ];

            if ($request->status === 'Delivered') {
                $updateData['purchase_amount'] = $request->purchase_amount;
                $updateData['supplier_name'] = $request->supplier_name;
                $updateData['delivery_date'] = $request->delivery_date;
            } else {
                unset($updateData['purchase_amount']);
                unset($updateData['supplier_name']);
                unset($updateData['delivery_date']);
            }
            
            if ($request->hasFile('proof_of_payment')) {
                $file = $request->file('proof_of_payment');
                $filename = time() . '_proof_' . uniqid() . '.' . $file->getClientOriginalExtension();
                
                $uploadPath = public_path('uploads/tds_payments');
                if (!file_exists($uploadPath)) {
                    mkdir($uploadPath, 0777, true);
                }
                
                $file->move($uploadPath, $filename);
                $updateData['proof_of_payment'] = $filename;
            }

            $tds->update($updateData);

            $logDetails = [
                'customer_name' => $tds->customer_name,
                'old_status' => $oldStatus,
                'new_status' => $request->status,
            ];
            
            if (isset($updateData['proof_of_payment'])) {
                $logDetails['proof_of_payment'] = $updateData['proof_of_payment'];
            }

            if (isset($updateData['delivery_date'])) {
                $logDetails['delivery_date'] = $updateData['delivery_date'];
            }
            
            $tds->logActivity('status_updated', $logDetails);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Status updated successfully!' . ($request->hasFile('proof_of_payment') ? ' Proof of payment uploaded.' : ''),
                'new_status' => $request->status
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            if (isset($filename) && $filename) {
                $filePath = public_path('uploads/tds_payments/' . $filename);
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update status: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $tds = Tds::findOrFail($id);

            $tds->logActivity('deleted', [
                'customer_name' => $tds->customer_name,
                'business_name' => $tds->business_name,
                'purchase_amount' => $tds->purchase_amount,
            ]);

            $tds->delete();

            DB::commit();

            return redirect()->route('tds.tdsModule')
                ->with('success', 'Dealer record deleted successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('tds.tdsModule')
                ->with('error', 'Failed to delete dealer: ' . $e->getMessage());
        }
    }

    public function updateSalesTarget(Request $request)
    {
        if (auth()->user()->role !== 'Admin' && !auth()->user()->is_admin) {
            return redirect()->back()
                ->with('error', 'Unauthorized access. Only admins can set sales targets.');
        }

        // $validated = $request->validate([
        //     'user_id' => 'required|exists:users,id',
        //     'month' => 'required|date_format:Y-m',
        //     // 'target_amount' => 'required|numeric|min:0',
        //     'notes' => 'nullable|string|max:500',
        // ]);
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'type' => 'required|in:New,Existing',
            'month' => 'nullable|date_format:Y-m',
            'date_started' => 'nullable|date',
            'target_amount' => 'nullable|numeric|min:0',
            'prorate_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $salesTarget = SalesTarget::updateOrCreate(
                [
                    'user_id' => $request->user_id,
                    'month' => $request->month,
                ],
                [
                    'type' => $request->type,
                    'date_started' => $request->date_started,
                    'target_amount' => $request->type === 'New'
                        ? $request->prorate_amount
                        : $request->target_amount,
                    'notes' => $request->notes,
                ]
            );

            $action = $salesTarget->wasRecentlyCreated ? 'created' : 'updated';
            
            $user = User::find($request->user_id);
            $salesTarget->logActivity($action, [
                'employee' => $user->name,
                'type' => $request->type,
                'date_started' => $request->date_started,
                'month' => $request->month,
                'target_amount' => $request->target_amount,
                'notes' => $request->notes,
            ]);

            DB::commit();

            $message = $action === 'created' 
                ? "Sales target set successfully for {$user->name}!" 
                : "Sales target updated successfully for {$user->name}!";

            return redirect()->route('tds.tdsModule')
                ->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to set sales target: ' . $e->getMessage());
        }
    }

    public function getActivityLogs(Request $request)
    {
        $tdsId = $request->input('tds_id');
        $limit = $request->input('limit', 50);

        try {
            $logs = TdsActivityLog::with('user')
                ->where('tds_id', $tdsId)
                ->latest()
                ->limit($limit)
                ->get()
                ->map(function($log) {
                    return [
                        'id' => $log->id,
                        'action' => $log->action,
                        'record_type' => $log->record_type,
                        'record_identifier' => $log->record_identifier,
                        'details' => $log->details,
                        'user_name' => $log->user ? $log->user->name : 'System',
                        'created_at' => $log->created_at,
                    ];
                });

            return response()->json([
                'success' => true,
                'logs' => $logs,
                'count' => $logs->count()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading activity logs: ' . $e->getMessage()
            ], 500);
        }
    }

    public function export(Request $request)
    {
        $query = Tds::with(['user', 'region']);

        if ($request->from && $request->to) {
            $query->whereBetween('date_of_registration', [$request->from . ' 00:00:00', $request->to . ' 23:59:59']);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->package) {
            $query->where('package_type', $request->package);
        }

        $records = $query->latest()->get();

        $filename = 'sales_performance_' . date('Y-m-d_His') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');

        fputcsv($output, [
            'Customer Type',
            'Lead Reference',
            'Date Registered',
            'Employee Name',
            'Area',
            'Customer Name',
            'Address',
            'Contact No',
            'Business Name',
            'Awarded Area',
            'Business Type',
            'Package Type',
            'Purchase Amount',
            'Lead Generator',
            'Supplier Name',
            'Status',
            'Target Timeline',
            'Delivery Date',
            'Additional Notes',
            'Date Created',
        ]);

        foreach ($records as $record) {
            fputcsv($output, [
                ucfirst($record->customer_type) ?? 'N/A',
                $record->lead_reference ?? 'N/A',
                $record->date_of_registration,
                $record->user ? $record->user->name : 'N/A',
                $this->getRegionDisplayName($record->region),
                $record->customer_name,
                $record->location ?? 'N/A',
                $record->contact_no ?? 'N/A',
                $record->business_name,
                $record->awarded_area ?? 'N/A',
                $record->business_type,
                ucfirst($record->package_type) ?? 'N/A',
                $record->purchase_amount,
                $record->lead_generator,
                $record->supplier_name,
                $record->status,
                ucfirst($record->timeline) ?? 'N/A',
                $record->delivery_date ?? 'N/A',
                $record->additional_notes ?? 'N/A',
                $record->created_at,
            ]);
        }

        fclose($output);
        exit;
    }

    public function history(Request $request)
    {
        if (auth()->user()->role != 'Admin' 
            && checkUserPrivilege('tds', auth()->user()->id) != 'yes'
            && checkUserPrivilege('sales_performance', auth()->user()->id) != 'yes') {
            abort(403, 'Unauthorized access to TDS History.');
        }

        $query = TdsActivityLog::with(['user', 'tds' => function ($query) {
            $query->withTrashed();
        }])
            ->latest();

        // dd($query->get()->take(10));
        if ($request->search) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('record_type', 'LIKE', "%{$search}%")
                ->orWhereHas('user', function ($q2) use ($search) {
                    $q2->where('name', 'LIKE', "%{$search}%");
                })
                ->orWhereHas('tds', function ($q3) use ($search) {
                    $q3->where('customer_name', 'LIKE', "%{$search}%")
                        ->orWhere('business_name', 'LIKE', "%{$search}%");
                });
            });
        }

        if ($request->from && $request->to) {
            $query->whereBetween('created_at', [$request->from . ' 00:00:00', $request->to . ' 23:59:59']);
        }

        if ($request->action) {
            $query->where('action', $request->action);
        }

        if ($request->user_id && auth()->user()->role == 'Admin') {
            $query->where('user_id', $request->user_id);
        } else {
            if (auth()->user()->role != 'Admin') {
                $query->where('user_id', auth()->id());
            }
        }

        $perPage = $request->input('per_page', 50);
        $perPage = in_array($perPage, [10, 25, 50, 100, 200]) ? $perPage : 50;

        $logs = $query->paginate($perPage);

        $actions = TdsActivityLog::select('action')
            ->distinct()
            ->whereNotNull('action')
            ->orderBy('action')
            ->pluck('action')
            ->toArray();

        if (empty($actions)) {
            $actions = ['created', 'updated', 'status_updated', 'deleted'];
        }

        $users = collect([]);
        if (auth()->user()->role == 'Admin') {
            $users = \App\User::orderBy('name')->get();
        }

        return view('forms.tds.history', [
            'header' => 'history',
            'logs' => $logs,
            'actions' => $actions,
            'users' => $users
        ]);
    }

    public function allSubmissions(Request $request)
    {
        if (auth()->user()->role != 'Admin' 
            && checkUserPrivilege('tds_records', auth()->user()->id) != 'yes') {
            abort(403, 'Unauthorized access to TDS Submissions.');
        }

        $query = Tds::query()
            ->select([
                'id',
                'date_of_registration',
                'created_at',
                'user_id',
                'area',
                'customer_name',
                'business_name',
                'program_type',
                'lead_generator',
                'lead_reference',
                'purchase_amount',
                'status',
            ])
            ->with([
                'user:id,name',
                'region:id,region,province,district',
            ]);

        if ($request->from && $request->to) {
            $query->whereBetween('date_of_registration', [$request->from, $request->to]);
        }
        
        if ($request->search) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'LIKE', "%{$search}%")
                  ->orWhere('business_name', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', function ($userQuery) use ($search) {
                      $userQuery->where('name', 'LIKE', "%{$search}%");
                  });
            });
        }

        if ($request->lead_generator && count($request->lead_generator) > 0) {
            $query->whereIn('lead_generator', $request->lead_generator);
        }

        if ($request->status && count($request->status) > 0) {
            $query->whereIn('status', $request->status);
        }

        $query->orderByDesc('created_at')
              ->orderByDesc('id');

        $perPage = (int) $request->input('per_page', 25);
        $perPage = in_array($perPage, [10, 25, 50, 100], true)
            ? $perPage
            : 25;

        $submissions = $query->paginate($perPage)->appends($request->query());

        return view('forms.tds.records', [
            'header' => 'allSubmissions',
            'submissions' => $submissions,
        ]);
    }

    // public function updateAmount(Request $request, $id)
    // {
    //     $request->validate([
    //         'purchase_amount' => 'required|numeric|min:0',
    //         'upload_docs' => 'nullable|mimes:jpg,jpeg,png,pdf|max:5120'
    //     ]);

    //     $record = Tds::findOrFail($id);

    //     $record->purchase_amount = $request->purchase_amount;

    //     $filePath = null;

    //     if ($request->hasFile('upload_docs')) {

    //         $uploadPath = public_path('uploads/tds_payments');

    //         if (!File::exists($uploadPath)) {
    //             File::makeDirectory($uploadPath, 0755, true);
    //         }

    //         if (!empty($record->upload_docs) &&
    //             File::exists($uploadPath.'/'.$record->upload_docs)) {
    //             File::delete($uploadPath.'/'.$record->upload_docs);
    //         }

    //         $file = $request->file('upload_docs');
    //         $filename = time().'_proof_'.uniqid().'.'.$file->getClientOriginalExtension();

    //         $file->move($uploadPath, $filename);

    //         $record->upload_docs = $filename;

    //         $filePath = $uploadPath.'/'.$filename;
    //     }

    //     Mail::to(['warren.banal@pascalresources.com.ph', 'maricel.solis@pascalresources.com.ph'])->send(new TdsAmountUpdated($record, $filePath));

    //     return redirect()->back()->with('success', 'Amount updated and email sent!');
    // }

    public function updateAmount(Request $request, $id)
    {
        $request->validate([
            'purchase_amount' => 'required|numeric|min:0',
            'upload_docs' => 'nullable|mimes:jpg,jpeg,png,pdf|max:5120'
        ]);

        $record = Tds::findOrFail($id);

        $record->purchase_amount = $request->purchase_amount;

        $filePath = null;

        if ($request->hasFile('upload_docs')) {

            $uploadPath = public_path('uploads/tds_payments');

            // ✅ Create folder if not exists
            if (!File::exists($uploadPath)) {
                File::makeDirectory($uploadPath, 0755, true);
            }

            // ✅ Delete old file safely
            if ($record->upload_docs && File::exists($uploadPath.'/'.$record->upload_docs)) {
                File::delete($uploadPath.'/'.$record->upload_docs);
            }

            $file = $request->file('upload_docs');
            $filename = time().'_proof_'.uniqid().'.'.$file->getClientOriginalExtension();

            $file->move($uploadPath, $filename);

            $record->upload_docs = $filename;

            $filePath = $uploadPath.'/'.$filename;
        }

        $record->save(); // ✅ IMPORTANT (you forgot this!)

        // ✅ Send Email safely
        try {
            Mail::to([
                'warren.banal@pascalresources.com.ph',
                'maricel.solis@pascalresources.com.ph'
            ])->send(new TdsAmountUpdated($record, $filePath));
        } catch (\Exception $e) {
            \Log::error('Mail Error: '.$e->getMessage());
        }

        return redirect()->back()->with('success', 'Amount updated and email sent!');
    }

    public function getZipCode(Request $request)
    {
        $lat = $request->lat;
        $lng = $request->lng;

        try {
            $client = new Client();

            $response = $client->get('https://nominatim.openstreetmap.org/reverse', [
                'headers' => [
                    'User-Agent' => 'TDS'
                ],
                'query' => [
                    'format' => 'json',
                    'lat' => $lat,
                    'lon' => $lng,
                    'addressdetails' => 1
                ]
            ]);

            $data = json_decode($response->getBody(), true);

            return response()->json([
                'success' => true,
                'postcode' => $data['address']['postcode'] ?? null
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function exportRecords(Request $request)
    {
        if (auth()->user()->role != 'Admin' 
            && checkUserPrivilege('tds_records', auth()->user()->id) != 'yes') {
            abort(403, 'Unauthorized access to TDS Submissions.');
        }

        $query = Tds::with(['user', 'region']);

        if ($request->from && $request->to) {
            $query->whereBetween('date_of_registration', [$request->from, $request->to]);
        }

        if (!empty($request->lead_generator)) {
            $query->whereIn('lead_generator', (array) $request->lead_generator);
        }
    
        if ($request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('customer_name', 'LIKE', "%{$search}%")
                ->orWhere('business_name', 'LIKE', "%{$search}%");
            });
        }

        $records = $query->latest('created_at')->get();

        $filename = 'tds_records';
        if ($request->from && $request->to) {
            $filename .= '_' . $request->from . '_to_' . $request->to;
        }
        $filename .= '_' . date('Y-m-d_His') . '.xls';
        
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
        echo '<head>';
        echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
        echo '<!--[if gte mso 9]>';
        echo '<xml>';
        echo '<x:ExcelWorkbook>';
        echo '<x:ExcelWorksheets>';
        echo '<x:ExcelWorksheet>';
        echo '<x:Name>TDS Records</x:Name>';
        echo '<x:WorksheetOptions>';
        echo '<x:Print>';
        echo '<x:ValidPrinterInfo/>';
        echo '</x:Print>';
        echo '</x:WorksheetOptions>';
        echo '</x:ExcelWorksheet>';
        echo '</x:ExcelWorksheets>';
        echo '</x:ExcelWorkbook>';
        echo '</xml>';
        echo '<![endif]-->';
        echo '<style>';
        echo 'table { border-collapse: collapse; width: 100%; font-family: Calibri, Arial, sans-serif; font-size: 11pt; }';
        echo 'th { background-color: #4472C4; color: white; font-weight: bold; text-align: center; padding: 10px 8px; border: 1px solid #2F5597; white-space: nowrap; }';
        echo 'td { padding: 8px; border: 1px solid #D0D0D0; vertical-align: top; }';
        echo 'tr:nth-child(even) { background-color: #F2F2F2; }';
        echo 'tr:nth-child(odd) { background-color: #FFFFFF; }';
        echo '.text-center { text-align: center; }';
        echo '.text-right { text-align: right; }';
        echo '.currency { text-align: right; }';
        echo '.badge { padding: 4px 8px; border-radius: 3px; font-weight: bold; display: inline-block; }';
        echo '.badge-success { background-color: #28a745; color: white; }';
        echo '.badge-warning { background-color: #ffc107; color: black; }';
        echo '.badge-info { background-color: #17a2b8; color: white; }';
        echo '.badge-danger { background-color: #dc3545; color: white; }';
        echo '.badge-secondary { background-color: #6c757d; color: white; }';
        echo '.badge-primary { background-color: #007bff; color: white; }';
        echo '</style>';
        echo '</head>';
        echo '<body>';
        
        echo '<table border="1">';
        
        echo '<thead>';
        echo '<tr>';
        echo '<th style="width: 100px;">Lead Reference</th>';
        echo '<th style="width: 100px;">Date Registered</th>';
        echo '<th style="width: 130px;">Submitted At</th>';
        echo '<th style="width: 150px;">Employee Name</th>';
        echo '<th style="width: 200px;">Area</th>';
        echo '<th style="width: 150px;">Customer Name</th>';
        echo '<th style="width: 120px;">Contact Number</th>';
        echo '<th style="width: 180px;">Business Name</th>';
        echo '<th style="width: 120px;">Business Type</th>';
        echo '<th style="width: 250px;">Business Location</th>';
        echo '<th style="width: 150px;">Awarded Area</th>';
        echo '<th style="width: 140px;">Package Type</th>';
        echo '<th style="width: 110px;">Purchase Amount</th>';
        echo '<th style="width: 110px;">Program Type</th>';
        echo '<th style="width: 150px;">Program Area</th>';
        echo '<th style="width: 120px;">Lead Generator</th>';
        echo '<th style="width: 150px;">Supplier Name</th>';
        echo '<th style="width: 100px;">Status</th>';
        echo '<th style="width: 100px;">Timeline</th>';
        echo '<th style="width: 100px;">Delivery Date</th>';
        echo '<th style="width: 250px;">Additional Notes</th>';
        echo '</tr>';
        echo '</thead>';
        
        echo '<tbody>';
        foreach ($records as $record) {
            $packageType = '';
            $packageClass = '';
            switch($record->package_type) {
                case 'EU': 
                    $packageType = 'EU - End User'; 
                    $packageClass = 'badge-secondary';
                    break;
                case 'D': 
                    $packageType = 'D - Dealer'; 
                    $packageClass = 'badge-info';
                    break;
                case 'MD': 
                    $packageType = 'MD - Mega Dealer'; 
                    $packageClass = 'badge-warning';
                    break;
                case 'AD': 
                    $packageType = 'AD - Area Distributor'; 
                    $packageClass = 'badge-primary';
                    break;
                default: 
                    $packageType = $record->package_type;
                    $packageClass = 'badge-secondary';
            }
            
            $statusClass = '';
            switch($record->status) {
                case 'Delivered': $statusClass = 'badge-success'; break;
                case 'For Delivery': $statusClass = 'badge-warning'; break;
                case 'Interested': $statusClass = 'badge-info'; break;
                case 'Decline': $statusClass = 'badge-danger'; break;
            }
            
            $regionDisplay = 'N/A';
            if ($record->region) {
                $regionDisplay = $record->region->region . ' - ' . $record->region->province;
                if ($record->region->district) {
                    $regionDisplay .= ' - ' . $record->region->district;
                }
            }
            
            echo '<tr>';
            echo '<td>' . htmlspecialchars($record->lead_reference) . '</td>';
            echo '<td class="text-center">' . \Carbon\Carbon::parse($record->date_of_registration)->format('M d, Y') . '</td>';
            echo '<td class="text-center">' . \Carbon\Carbon::parse($record->created_at)->format('M d, Y h:i A') . '</td>';
            echo '<td>' . ($record->user ? htmlspecialchars($record->user->name) : 'N/A') . '</td>';
            echo '<td>' . htmlspecialchars($regionDisplay) . '</td>';
            echo '<td>' . htmlspecialchars($record->customer_name) . '</td>';
            echo '<td class="text-center">' . htmlspecialchars($record->contact_no ?? 'N/A') . '</td>';
            echo '<td>' . htmlspecialchars($record->business_name) . '</td>';
            echo '<td>' . htmlspecialchars($record->business_type) . '</td>';
            echo '<td>' . htmlspecialchars($record->location) . '</td>';
            echo '<td>' . htmlspecialchars($record->awarded_area ?? 'N/A') . '</td>';
            echo '<td class="text-center"><span class="badge ' . $packageClass . '">' . htmlspecialchars($packageType) . '</span></td>';
            echo '<td class="currency">₱ ' . number_format($record->purchase_amount, 2) . '</td>';
            echo '<td class="text-center">' . htmlspecialchars($record->program_type ?? 'N/A') . '</td>';
            echo '<td>' . htmlspecialchars($record->program_area ?? 'N/A') . '</td>';
            echo '<td class="text-center">' . htmlspecialchars($record->lead_generator) . '</td>';
            echo '<td>' . htmlspecialchars($record->supplier_name) . '</td>';
            echo '<td class="text-center"><span class="badge ' . $statusClass . '">' . htmlspecialchars($record->status) . '</span></td>';
            echo '<td class="text-center">' . ($record->timeline ? \Carbon\Carbon::parse($record->timeline)->format('M d, Y') : 'N/A') . '</td>';
            echo '<td class="text-center">' . ($record->delivery_date ? \Carbon\Carbon::parse($record->delivery_date)->format('M d, Y') : 'N/A') . '</td>';
            echo '<td>' . htmlspecialchars($record->additional_notes ?? 'N/A') . '</td>';
            echo '</tr>';
        }
        echo '</tbody>';
        
        echo '</table>';
        echo '</body>';
        echo '</html>';
        
        exit;
    }
}
