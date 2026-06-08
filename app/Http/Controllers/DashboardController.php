<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\SynapCores;
use App\Models\RetentionOfferLog;
use App\DataTables\LoyaltyMemberDataTable;
use Yajra\DataTables\Facades\DataTables;

class DashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(SynapCores $synapcores, LoyaltyMemberDataTable $dataTable)
    {
        $sql = "
            SELECT
                id,
                tier,
                tenure_months,
                visits_30d,
                spend_30d,
                last_visit_at,
                AUTOML.PREDICT(
                    'churn_v1',
                    tier,
                    tenure_months,
                    visits_30d,
                    spend_30d,
                    last_visit_at
                ) AS churn_probability
            FROM loyalty_members
            WHERE tier IN ('Gold', 'Platinum')
            ORDER BY churn_probability DESC
            LIMIT 50;
        ";

        $result = $synapcores->execute($sql);

        $error = null;
        $data = collect();

        // dump($result);

        if (isset($result['error'])) {

            $error = $result['error']['message'];

        } else if (!empty($result['data']['rows'][0][0])) {

            $rawResult = $result['data']['rows'][0][0];
            $predictionResult = json_decode($rawResult, true);

            if (
                json_last_error() === JSON_ERROR_NONE &&
                ($predictionResult['status'] ?? null) === 'error'
            ) {
                $error = $predictionResult['error'];
            }
        } 

        if (!$error && isset($result['data']['rows'])) {

            $columns = collect($result['data']['columns'])
                ->pluck('name')
                ->toArray();

            $data = collect($result['data']['rows'])
                ->map(fn ($row) => array_combine($columns, $row));
        }

        if (request()->ajax()) {

            if ($error) {
                return response()->json([
                    'error' => $error
                ], 500);
            }

            return DataTables::of($data)
                ->addColumn('action', function ($row) {

                    return '
                        <form action="'.route('send.offer').'" method="POST">
                            '.csrf_field().'
                            <input type="hidden"
                                name="loyalty_member_id"
                                value="'.$row['id'].'">

                            <button type="submit"
                                    class="btn btn-sm btn-info">
                                Send Retention Offer
                            </button>
                        </form>
                    ';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('home', compact('error'));
    }

    public function sendOffer (Request $request) {
        $request->validate([
            'loyalty_member_id' => 'required|exists:loyalty_members,id'
        ]);

        RetentionOfferLog::create([
            'loyalty_member_id' => $request->loyalty_member_id
        ]);

        return redirect()->route('home')->with('success', 'Offer sent successfully!');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
