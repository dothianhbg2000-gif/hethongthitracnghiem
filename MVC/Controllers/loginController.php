<?php
class LoginController extends Controller
{
    public function login()
    {
        header('Content-Type: application/json; charset=UTF-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo (new LoginResponse(
                "error",
                "Method Not Allowed. Chỉ hỗ trợ POST"
            ))->toJson();
            return;
        }

        $data = json_decode(file_get_contents("php://input"), true);
        $request = new LoginRequest($data ?? []);

        $mUser = $this->model("User_m");
        $loginService = new LoginService($mUser);

        $response = $loginService->login($request);

        if ($response->status === "error") {
            switch ($response->message) {
                case "Thiếu username hoặc password":
                    http_response_code(400);
                    break;
                case "Không tìm thấy user":
                    http_response_code(404);
                    break;
                case "Sai mật khẩu":
                    http_response_code(401);
                    break;
                default:
                    http_response_code(500);
                    break;
            }
        } else {
            http_response_code(200);
        }

        echo $response->toJson();
    }
}