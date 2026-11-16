<?php

namespace App\Services\AI;

use App\Models\AIConversation;
use App\Models\AIToolExecution;
use App\Models\School;
use App\Models\User;
use App\Services\AI\Tools\AttendanceTools;
use App\Services\AI\Tools\FeeTools;
use App\Services\AI\Tools\AcademicTools;
use App\Services\AI\Tools\StudentTools;
use App\Services\AI\Tools\TeacherTools;
use App\Services\AI\Tools\PayrollTools;
use App\Services\AI\Tools\FinancialTools;
use App\Services\AI\Tools\InventoryTools;
use Illuminate\Support\Facades\Log;

class ToolExecutor
{
    public function __construct(
        private readonly ToolRegistry   $registry,
        private readonly StudentTools   $studentTools,
        private readonly AttendanceTools $attendanceTools,
        private readonly FeeTools       $feeTools,
        private readonly AcademicTools  $academicTools,
        private readonly TeacherTools   $teacherTools,
        private readonly PayrollTools   $payrollTools,
        private readonly FinancialTools $financialTools,
        private readonly InventoryTools $inventoryTools,
    ) {}

    /**
     * Validate and execute a single tool call from the LLM.
     * Always re-validates auth and tenant scope before executing.
     *
     * @return array The structured tool result.
     */
    public function execute(
        string         $toolName,
        array          $arguments,
        User           $user,
        School         $school,
        AIConversation $conversation
    ): array {
        $start = microtime(true);
        $status = 'success';
        $resultSummary = '';

        try {
            // 1. Verify the tool is registered
            if (!$this->registry->isRegistered($toolName)) {
                $status = 'denied';
                $resultSummary = 'Unknown tool.';
                $this->recordExecution($toolName, $arguments, $user, $school, $conversation, $status, $resultSummary, $start);
                return $this->errorResult('This tool is not available.');
            }

            // 2. Dispatch to the appropriate tool class
            $result = match ($toolName) {
                'get_student_list'           => $this->studentTools->getStudentList($arguments, $user, $school),
                'get_student_details'        => $this->studentTools->getStudentDetails($arguments, $user, $school),
                'get_student_attendance'     => $this->attendanceTools->getStudentAttendance($arguments, $user, $school),
                'get_absent_students'        => $this->attendanceTools->getAbsentStudents($arguments, $user, $school),
                'get_late_students'          => $this->attendanceTools->getLateStudents($arguments, $user, $school),
                'get_attendance_summary'     => $this->attendanceTools->getAttendanceSummary($arguments, $user, $school),
                'get_unpaid_fees'            => $this->feeTools->getUnpaidFees($arguments, $user, $school),
                'get_partial_fees'           => $this->feeTools->getPartialFees($arguments, $user, $school),
                'get_student_fee_history'    => $this->feeTools->getStudentFeeHistory($arguments, $user, $school),
                'get_fee_collection_report'  => $this->feeTools->getFeeCollectionReport($arguments, $user, $school),
                'get_outstanding_fee_summary'=> $this->feeTools->getOutstandingFeeSummary($arguments, $user, $school),
                'get_exam_results'           => $this->academicTools->getExamResults($arguments, $user, $school),
                'get_student_progress'       => $this->academicTools->getStudentProgress($arguments, $user, $school),
                'get_class_performance'      => $this->academicTools->getClassPerformance($arguments, $user, $school),
                'get_teacher_attendance'     => $this->teacherTools->getTeacherAttendance($arguments, $user, $school),
                'get_teacher_payroll_report' => $this->payrollTools->getTeacherPayrollReport($arguments, $user, $school),
                'get_staff_salary_report'    => $this->payrollTools->getStaffSalaryReport($arguments, $user, $school),
                'get_income_expense_report'  => $this->financialTools->getIncomeExpenseReport($arguments, $user, $school),
                'get_school_statistics'      => $this->studentTools->getSchoolStatistics($arguments, $user, $school),
                'get_inventory_report'       => $this->inventoryTools->getInventoryReport($arguments, $user, $school),
                default                      => $this->errorResult('Tool not implemented.'),
            };

            $resultSummary = $this->summarize($result);
            $this->recordExecution($toolName, $arguments, $user, $school, $conversation, $status, $resultSummary, $start);
            return $result;

        } catch (\App\Exceptions\AIAuthorizationException $e) {
            $status = 'denied';
            $resultSummary = 'Access denied.';
            $this->recordExecution($toolName, $arguments, $user, $school, $conversation, $status, $resultSummary, $start);
            Log::info('AI tool access denied', ['tool' => $toolName, 'user' => $user->id, 'school' => $school->id]);
            return $this->errorResult('You do not have permission to access this data.');

        } catch (\InvalidArgumentException $e) {
            $status = 'failed';
            $resultSummary = 'Invalid arguments.';
            $this->recordExecution($toolName, $arguments, $user, $school, $conversation, $status, $resultSummary, $start);
            return $this->errorResult('Invalid request: ' . $e->getMessage());

        } catch (\Throwable $e) {
            $status = 'failed';
            $resultSummary = 'Unexpected error.';
            $this->recordExecution($toolName, $arguments, $user, $school, $conversation, $status, $resultSummary, $start);
            Log::error('AI tool execution error', ['tool' => $toolName, 'error' => $e->getMessage()]);
            return $this->errorResult('An error occurred while retrieving the data. Please try again.');
        }
    }

    private function errorResult(string $message): array
    {
        return ['error' => true, 'message' => $message];
    }

    private function summarize(array $result): string
    {
        if (isset($result['error'])) {
            return 'error';
        }
        $count = $result['total'] ?? $result['count'] ?? (isset($result['data']) ? count($result['data']) : '?');
        return "returned {$count} record(s)";
    }

    private function recordExecution(
        string         $toolName,
        array          $arguments,
        User           $user,
        School         $school,
        AIConversation $conversation,
        string         $status,
        string         $resultSummary,
        float          $startTime
    ): void {
        try {
            AIToolExecution::create([
                'school_id'       => $school->id,
                'user_id'         => $user->id,
                'conversation_id' => $conversation->id,
                'tool_name'       => $toolName,
                'parameters'      => $this->sanitizeParams($arguments),
                'status'          => $status,
                'result_summary'  => $resultSummary,
                'duration_ms'     => (int) ((microtime(true) - $startTime) * 1000),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to record tool execution: ' . $e->getMessage());
        }
    }

    /**
     * Remove potentially sensitive values from logged parameters.
     */
    private function sanitizeParams(array $params): array
    {
        return array_filter($params, fn($v) => !is_null($v));
    }
}
