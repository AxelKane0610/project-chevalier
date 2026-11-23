<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\DB;

class TestFetchXml extends Controller
{
    //
    public function index(){
        if (auth()->user()->hasRole('ROLE_SUPER_ADMIN')) {
            return view('test-fetch-xml');
        }
    }

    public function runPythonScript(Request $request)
    {
        $targetId = $request->input('target_id', '5167074869');

        $pythonPath = 'C:/Users/HP/Desktop/Project/fetch_cdax_data/venv/Scripts/python.exe';
        $scriptPath = 'C:/Users/HP/Desktop/Project/fetch_cdax_data/fetch-cdax-data-final.py';
        $xmlFolder  = 'C:/Users/HP/Desktop/Project/fetch_cdax_data';

        $process = new Process([$pythonPath, $scriptPath, $targetId]);
        $process->setWorkingDirectory($xmlFolder);
        $process->setTimeout(180);
        $process->run();

        if (!$process->isSuccessful()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Lỗi hệ thống Python: ' . $process->getErrorOutput(),
            ], 500);
        }

        $outputJson = trim($process->getOutput());
        $result = json_decode($outputJson, true);

        if (!isset($result['status']) || $result['status'] === 'error') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Lỗi từ CRM/Python: ' . ($result['message'] ?? 'Unknown error'),
            ], 500);
        }

        $groupedData = $result['data'] ?? [];
        $incidents = $groupedData['incidents'] ?? [];
        $modifiers = $groupedData['case_modifiers'] ?? [];

        if (empty($incidents) && empty($modifiers)) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Không tìm thấy dữ liệu nào từ CRM cho ID này.',
            ]);
        }

        DB::beginTransaction();
        try {
            foreach ($incidents as $record) {
                DB::table('incidents')->updateOrInsert(
                    ['hpi_caseid' => $record['hpi_caseid'] ?? null],
                    [
                        'statuscode'               => $record['statuscode@OData.Community.Display.V1.FormattedValue'] ?? null,
                        'hpi_problemdescription'   => $record['hpi_problemdescription'] ?? null,
                        'updated_at'               => now(),
                    ]
                );
            }

            $modifiersByCase = [];

            foreach ($modifiers as $mod) {
                $caseId = $mod['ab.case_id']
                    ?? $mod['hpi_caseid']
                    ?? $targetId;

                $modifierName = $mod['hpi_casemodifiername@OData.Community.Display.V1.FormattedValue']
                    ?? $mod['hpi_casemodifiername']
                    ?? $mod['case_modifier_name']
                    ?? null;

                $modifierValue = $mod['hpi_value@OData.Community.Display.V1.FormattedValue']
                    ?? $mod['hpi_value']
                    ?? $mod['value']
                    ?? null;

                if (empty($caseId)) {
                    continue;
                }

                $modifiersByCase[$caseId][] = [
                    'hpi_caseid'           => $caseId,
                    'hpi_casemodifiername' => $modifierName,
                    'hpi_value'            => $modifierValue,
                ];
            }

            foreach ($modifiersByCase as $caseId => $rowsToInsert) {
                // Xóa bản cũ của riêng case này trước khi insert danh sách mới
                DB::table('case_modifiers')->where('hpi_caseid', $caseId)->delete();

                // Insert từng phần tử thành 1 dòng riêng biệt trong DB
                DB::table('case_modifiers')->insert($rowsToInsert);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => sprintf(
                    'Đã đồng bộ %d incidents và %d case_modifiers thành công!',
                    count($incidents),
                    count($modifiers)
                ),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Lỗi khi ghi vào Database: ' . $e->getMessage(),
            ], 500);
        }
    }
}
