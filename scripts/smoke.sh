#!/bin/sh
# Smoke test: panggil /health dari DALAM container app (tidak bergantung jaringan Jenkins).
# Gagal (exit 1) jika respons bukan HTTP 200.
for i in 1 2 3 4 5 6 7 8 9 10; do
  code=$(docker compose exec -T app curl -s -o /dev/null -w '%{http_code}' http://localhost/health || true)
  echo "Smoke test percobaan $i: HTTP $code"
  if [ "$code" = "200" ]; then
    echo "Smoke test LULUS"
    exit 0
  fi
  sleep 4
done
echo "Smoke test GAGAL: /health tidak mengembalikan 200"
exit 1
