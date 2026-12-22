import os
import unittest

os.environ.setdefault("AI_SERVICE_TOKEN", "test-only-internal-token")

from fastapi.testclient import TestClient

from app import app


class FastApiSecurityTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.client = TestClient(app)
        cls.headers = {"X-AI-Service-Token": "test-only-internal-token"}

    def test_health_is_available_for_container_health_checks(self) -> None:
        response = self.client.get("/health")
        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json()["status"], "ok")

    def test_routes_reject_missing_internal_token(self) -> None:
        response = self.client.get("/routes")
        self.assertEqual(response.status_code, 401)

    def test_routes_reject_invalid_internal_token(self) -> None:
        response = self.client.get(
            "/routes",
            headers={"X-AI-Service-Token": "wrong-token"},
        )
        self.assertEqual(response.status_code, 401)

    def test_routes_accept_valid_internal_token(self) -> None:
        response = self.client.get("/routes", headers=self.headers)
        self.assertEqual(response.status_code, 200)
        self.assertIn("routes", response.json())

    def test_predict_accepts_valid_internal_token(self) -> None:
        routes = self.client.get("/routes", headers=self.headers).json()["routes"]
        if not routes:
            self.skipTest("The model artifact does not expose any routes.")

        response = self.client.post(
            "/predict",
            headers=self.headers,
            json={
                "route": routes[0],
                "date": "2026-12-22",
                "hour": 10,
                "direction": 0,
            },
        )
        self.assertEqual(response.status_code, 200)
        self.assertTrue(response.json()["success"])

    def test_wildcard_cors_is_not_enabled(self) -> None:
        response = self.client.options(
            "/routes",
            headers={"Origin": "https://example.invalid"},
        )
        self.assertNotEqual(
            response.headers.get("access-control-allow-origin"),
            "*",
        )


if __name__ == "__main__":
    unittest.main()
