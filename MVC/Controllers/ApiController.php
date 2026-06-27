<?php
class ApiController extends Controller
{
    // LOGIN
    public function login()
    {
        header('Content-Type: application/json; charset=UTF-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode([
                "status" => "error",
                "message" => "Method Not Allowed. Chỉ hỗ trợ POST"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $data = json_decode(file_get_contents("php://input"), true);

        $username = $data['username'] ?? $_POST['username'] ?? '';
        $password = $data['password'] ?? $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => "Thiếu username hoặc password"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $mUser = $this->model("User_m");
        $user = $mUser->findByUsername($username);

        if (!$user) {
            http_response_code(404);
            echo json_encode([
                "status" => "error",
                "message" => "Không tìm thấy user"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $storedPassword = $user['password_hash'] ?? '';
        $isValid = false;

        if (
            strpos($storedPassword, '$2y$') === 0 ||
            strpos($storedPassword, '$2a$') === 0 ||
            strpos($storedPassword, '$2b$') === 0
        ) {
            $isValid = password_verify($password, $storedPassword);
        } else {
            $isValid = ($password === $storedPassword);
        }

        if (!$isValid) {
            http_response_code(401);
            echo json_encode([
                "status" => "error",
                "message" => "Sai mật khẩu"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        unset($user['password_hash']);

        echo json_encode([
            "status" => "success",
            "message" => "Đăng nhập thành công",
            "user" => $user
        ], JSON_UNESCAPED_UNICODE);
    }

    // LẤY DANH SÁCH ĐỀ THI
    public function exams()
    {
        header('Content-Type: application/json; charset=UTF-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo json_encode([
                "status" => "error",
                "message" => "Method Not Allowed. Chỉ hỗ trợ GET"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $mExam = $this->model("Dethi_m");
        $list = $mExam->list();

        echo json_encode([
            "status" => "success",
            "data" => $list
        ], JSON_UNESCAPED_UNICODE);
    }

    // LẤY CÂU HỎI THEO ĐỀ
    public function questions($id = null)
    {
        header('Content-Type: application/json; charset=UTF-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo json_encode([
                "status" => "error",
                "message" => "Method Not Allowed. Chỉ hỗ trợ GET"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (!$id) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => "Thiếu id đề thi"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $mQuestion = $this->model("Cauhoi_m");
        $questions = $mQuestion->getByExam($id);

        if (!$questions || count($questions) === 0) {
            echo json_encode([
                "status" => "error",
                "message" => "Đề thi không tồn tại hoặc chưa có câu hỏi",
                "data" => []
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        // Ẩn đáp án đúng và giải thích
        foreach ($questions as &$q) {
            unset($q['dap_an_dung'], $q['giai_thich']);
        }

        echo json_encode([
            "status" => "success",
            "data" => $questions
        ], JSON_UNESCAPED_UNICODE);
    }

    // NỘP BÀI (bản API rút gọn)
    public function submit()
    {
        header('Content-Type: application/json; charset=UTF-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode([
                "status" => "error",
                "message" => "Method Not Allowed. Chỉ hỗ trợ POST"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $data = json_decode(file_get_contents("php://input"), true);

        $answers = $data['answers'] ?? [];
        $examId  = (int)($data['examId'] ?? 0);

        if ($examId <= 0) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => "Thiếu examId"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (!is_array($answers) || count($answers) === 0) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => "Thiếu answers"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $mQuestion = $this->model("Cauhoi_m");
        $questions = $mQuestion->getByExam($examId);

        if (!$questions || count($questions) === 0) {
            http_response_code(404);
            echo json_encode([
                "status" => "error",
                "message" => "Đề thi không tồn tại hoặc chưa có câu hỏi"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        // questionId => answer
        $userAnswers = [];
        foreach ($answers as $a) {
            if (isset($a['questionId'], $a['answer'])) {
                $userAnswers[(int)$a['questionId']] = strtoupper(trim($a['answer']));
            }
        }

        $score = 0;
        $correctCnt = 0;
        $total = count($questions);

        foreach ($questions as $q) {
            $qid = (int)$q['id'];
            $correct = strtoupper(trim($q['dap_an_dung'] ?? ''));

            if (isset($userAnswers[$qid]) && $userAnswers[$qid] === $correct) {
                $correctCnt++;
                $score += (int)($q['diem'] ?? 1);
            }
        }

        echo json_encode([
            "status" => "success",
            "examId" => $examId,
            "score" => $score,
            "correct_cnt" => $correctCnt,
            "total" => $total
        ], JSON_UNESCAPED_UNICODE);
    }

    // LỊCH SỬ BÀI LÀM THEO HỌC VIÊN
    // GET /ApiController/history/3
    public function history($hocvien_id = null)
    {
        header('Content-Type: application/json; charset=UTF-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo json_encode([
                "status" => "error",
                "message" => "Method Not Allowed. Chỉ hỗ trợ GET"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $hocvien_id = (int)$hocvien_id;

        if ($hocvien_id <= 0) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => "Thiếu hocvien_id"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $mLamBai = $this->model("LamBai_m");
        $history = $mLamBai->listHistory($hocvien_id);

        echo json_encode([
            "status" => "success",
            "hocvien_id" => $hocvien_id,
            "data" => $history
        ], JSON_UNESCAPED_UNICODE);
    }
}