<?php
declare(strict_types=1);

namespace order;

const CUSTOMER_NAME = "customerName";
const CUSTOMER_EMAIL = "customerEmail";
const ITEMS = "items";

class OrderController
{
    private OrderService $orderService;

    public function __construct(OrderService $orderService) {
        $this->orderService = $orderService;
    }

    public function create(): void {
        // We read the raw input and decode it as JSON. We expect the client to send a JSON body with the order details.
        // PHP only auto-parses the form-data into $_POST, so for JSON we need to do this manually.
        validateContentType();
        $data = json_decode(file_get_contents('php://input'), true);

        if(!isset($data[CUSTOMER_NAME], $data[CUSTOMER_EMAIL], $data[ITEMS])) {
            $this->jsonResponse(['error' => 'Missing required fields'], 400);
            return;
        }

        if(!filter_var($data[CUSTOMER_EMAIL], FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(['error' => 'Invalid email format'], 422);
            return;
        }

        if(!is_array($data[ITEMS]) || count($data[ITEMS]) === 0) {
            $this->jsonResponse(['error' => 'Items must be a non-empty array'], 422);
            return;
        }

        try {
            $order = $this->orderService->createOrder($data);
            $this->jsonResponse($order->toArray(), 201);
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 422);
        }
    }

    public function validateContentType(): bool {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if(stripos($contentType, 'application/json') === false) {
            $this->jsonResponse(['error' => 'Content-Type must be application/json'], 415);
            return false;
        }
        return true;
    }

    public function readAll(): void {
        $status = $_GET['status'] ?? null; // query params
        $orders = $this->orderService->getAllOrders($status);
        $this->jsonResponse(array_map(fn(Order $o) => $o->toArray(), $orders));
    }

    public function readOne(int $id): void {
        // here we don't have query params
        $order = $this->orderService->getOrderById($id);
        $this->jsonResponse($order->toArray(), 200);
    }

    public function update(int $id): void {
        $data = json_decode(file_get_contents('php://input'), true);

        if($data === null) {
            $this->jsonResponse(['error' => 'Invalid JSON body'], 400);
            return;
        }
        // todo
    }

    public function delete() {
        // todo implement this. Don't forget to check if the order exists before deleting and return appropriate status codes.
    }

    private function jsonResponse(array $data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
    }
}