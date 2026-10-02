package internal.nori;

import java.io.ByteArrayInputStream;
import java.net.InetSocketAddress;
import java.net.Socket;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.nio.charset.StandardCharsets;
import java.time.Duration;
import java.util.ArrayList;
import java.util.Arrays;
import java.util.List;

/** Executed against the real Lucene dictionary and a real HTTP listener during mvn test. */
public final class NoriServiceSelfTest {
    private static int assertions;
    private static final HttpClient CLIENT = HttpClient.newBuilder()
            .connectTimeout(Duration.ofSeconds(3)).build();

    public static void main(String[] args) throws Exception {
        try (NoriService service = new NoriService(new InetSocketAddress("127.0.0.1", 0))) {
            var title = service.analyze("리스본에서 한 달 살기");
            check(title.containsAll(List.of("리스본", "달", "살")), "title content words retained");
            check(!title.contains("에서") && !title.contains("기"), "particles and endings filtered");
            equal(List.of("숙소", "병원"), service.analyze("숙소에서 병원까지"));
            check(service.analyze("한국어").contains("한국어"), "uninflected Korean noun retained");
            equal(List.of("가곡역", "가곡", "역"), service.analyze("가곡역"));
            equal(List.of("한국"), service.analyze("韓國"));
            equal(List.of("abc", "123", "abc", "123"), service.analyze("ABC 123 ABC 123"));
            equal(List.of(), service.analyze(""));
            equal(List.of(), service.analyze(" \n\t"));
            check(service.analyze("<p>숙소</p>").contains("p"), "raw HTML is not stripped here");
            equal("{\"tokens\":[\"quote\\\"\",\"slash\\\\\",\"\\n\\u0001\"]}",
                    NoriService.tokensJson(List.of("quote\"", "slash\\", "\n\u0001")));
            equal(65536, NoriService.readBody(new ByteArrayInputStream(new byte[65536])).length);
            try {
                NoriService.readBody(new ByteArrayInputStream(new byte[65537]));
                throw new AssertionError("body limit was ignored");
            } catch (NoriService.BodyTooLarge expected) {
                assertions++;
            }

            service.start();
            URI base = URI.create("http://127.0.0.1:" + service.port());
            response(base, "/health", "GET", null, new byte[0], 200, "{\"status\":\"ok\"}");
            response(base, "/analyze", "POST", "text/plain; charset=UTF-8", utf8("숙소에서 병원까지"),
                    200, "{\"tokens\":[\"숙소\",\"병원\"]}");
            response(base, "/analyze", "POST", "Text/Plain; Charset=\"utf-8\"", utf8("ABC 123 ABC"),
                    200, "{\"tokens\":[\"abc\",\"123\",\"abc\"]}");
            response(base, "/analyze", "POST", "text/plain; charset=UTF-8", new byte[0], 200,
                    "{\"tokens\":[]}");
            response(base, "/analyze", "POST", "text/plain; charset=UTF-8", utf8("한국어 😀"), 200, null);
            for (byte[] invalid : List.of(new byte[]{(byte) 0xc0, (byte) 0xaf},
                    new byte[]{(byte) 0xe3, (byte) 0x81}, new byte[]{(byte) 0xff},
                    new byte[]{(byte) 0xed, (byte) 0xa0, (byte) 0x80})) {
                response(base, "/analyze", "POST", "text/plain; charset=UTF-8", invalid, 400, null);
            }
            response(base, "/analyze", "POST", "text/plain; charset=UTF-8", spaces(65536), 200,
                    "{\"tokens\":[]}");
            response(base, "/analyze", "POST", "text/plain; charset=UTF-8", spaces(65537), 413, null);
            response(base, "/analyze", "POST", "text/plain; charset=UTF-8", utf8("가".repeat(21846)), 413, null);
            // An unknown length makes HttpClient send chunked transfer encoding.
            HttpRequest chunked = HttpRequest.newBuilder(base.resolve("/analyze"))
                    .timeout(Duration.ofSeconds(5)).header("Content-Type", "text/plain; charset=UTF-8")
                    .POST(HttpRequest.BodyPublishers.ofInputStream(() -> new ByteArrayInputStream(spaces(65537))))
                    .build();
            equal(413, CLIENT.send(chunked, HttpResponse.BodyHandlers.ofString()).statusCode());
            response(base, "/analyze", "POST", "application/json", utf8("{}"), 415, null);
            response(base, "/analyze", "POST", "text/plain; charset=latin1", utf8("숙소"), 415, null);
            response(base, "/analyze", "POST", null, utf8("숙소"), 415, null);
            for (String method : List.of("GET", "PUT", "DELETE", "OPTIONS", "HEAD")) {
                response(base, "/analyze", method, null, new byte[0], 405, null);
            }
            response(base, "/health", "POST", null, new byte[0], 405, null);
            response(base, "/analyze/extra", "POST", "text/plain", new byte[0], 404, null);
            response(base, "/missing", "GET", null, new byte[0], 404, null);
            overload(service, base);
            unfinishedRejectedHeaders(service, base);
            // Concurrent reuse must not corrupt Analyzer token streams or duplicate ordering.
            var calls = new ArrayList<java.util.concurrent.CompletableFuture<Void>>();
            for (int i = 0; i < 4; i++) {
                calls.add(java.util.concurrent.CompletableFuture.runAsync(() -> {
                    try {
                        for (int j = 0; j < 20; j++) {
                            equal(List.of("숙소", "병원", "abc", "abc"), service.analyze("숙소에서 병원까지 ABC ABC"));
                        }
                    } catch (Exception exception) {
                        throw new RuntimeException(exception);
                    }
                }));
            }
            for (var call : calls) call.join();
        }
        System.out.println("Nori self-test PASS (" + assertions + " assertions)");
    }

    private static void overload(NoriService service, URI base) throws Exception {
        List<Socket> sockets = new ArrayList<>();
        try {
            for (int i = 0; i < NoriService.WORKERS; i++) {
                Socket socket = new Socket("127.0.0.1", service.port());
                sockets.add(socket);
                socket.getOutputStream().write(utf8("POST /analyze HTTP/1.1\r\nHost: localhost\r\n"
                        + "Content-Type: text/plain; charset=UTF-8\r\nContent-Length: 10\r\n\r\n"));
                socket.getOutputStream().flush();
            }
            long deadline = System.nanoTime() + Duration.ofSeconds(5).toNanos();
            while (service.activeRequests() != NoriService.WORKERS && System.nanoTime() < deadline) {
                Thread.sleep(10);
            }
            equal(NoriService.WORKERS, service.activeRequests());
            response(base, "/analyze", "POST", "text/plain; charset=UTF-8", utf8("숙소"), 503, null);
        } finally {
            for (Socket socket : sockets) socket.close();
        }
        long deadline = System.nanoTime() + Duration.ofSeconds(5).toNanos();
        while (service.activeRequests() > 0 && System.nanoTime() < deadline) Thread.sleep(10);
        equal(0, service.activeRequests());
        response(base, "/health", "GET", null, new byte[0], 200, "{\"status\":\"ok\"}");
    }

    private static void response(URI base, String path, String method, String type, byte[] body,
                                 int status, String expected) throws Exception {
        var builder = HttpRequest.newBuilder(base.resolve(path)).timeout(Duration.ofSeconds(5));
        if (type != null) builder.header("Content-Type", type);
        var response = CLIENT.send(builder.method(method, HttpRequest.BodyPublishers.ofByteArray(body)).build(),
                HttpResponse.BodyHandlers.ofString(StandardCharsets.UTF_8));
        equal(status, response.statusCode());
        if (expected != null) equal(expected, response.body());
        if (!method.equals("HEAD")) {
            equal("application/json; charset=UTF-8", response.headers().firstValue("Content-Type").orElse(""));
        }
        if (status == 405) equal(path.equals("/health") ? "GET" : "POST", response.headers().firstValue("Allow").orElse(""));
        if (status == 503) equal("1", response.headers().firstValue("Retry-After").orElse(""));
    }

    private static void unfinishedRejectedHeaders(NoriService service, URI base) throws Exception {
        List<Socket> sockets = new ArrayList<>();
        Socket unfinished = null;
        try {
            try {
                for (int i = 0; i < NoriService.WORKERS; i++) {
                    Socket socket = new Socket("127.0.0.1", service.port());
                    sockets.add(socket);
                    socket.getOutputStream().write(utf8("POST /analyze HTTP/1.1\r\nHost: localhost\r\n"
                            + "Content-Type: text/plain\r\nContent-Length: 10\r\n\r\n"));
                    socket.getOutputStream().flush();
                }
                long deadline = System.nanoTime() + Duration.ofSeconds(5).toNanos();
                while (service.activeRequests() != NoriService.WORKERS && System.nanoTime() < deadline)
                    Thread.sleep(10);
                equal(NoriService.WORKERS, service.activeRequests());
                unfinished = new Socket("127.0.0.1", service.port());
                unfinished.getOutputStream().write('P');
                unfinished.getOutputStream().flush();
                deadline = System.nanoTime() + Duration.ofSeconds(5).toNanos();
                while (service.rejectedRequestsInFlight() == 0 && System.nanoTime() < deadline) Thread.sleep(10);
                check(service.rejectedRequestsInFlight() > 0, "unfinished request is in rejection worker");
            } finally {
                for (Socket socket : sockets) socket.close();
            }
            long deadline = System.nanoTime() + Duration.ofSeconds(5).toNanos();
            while (service.activeRequests() > 0 && System.nanoTime() < deadline) Thread.sleep(10);
            equal(0, service.activeRequests());
            // The rejected socket remains open: it must not block the HTTP dispatcher.
            response(base, "/health", "GET", null, new byte[0], 200, "{\"status\":\"ok\"}");
        } finally {
            if (unfinished != null) unfinished.close();
        }
    }

    private static byte[] utf8(String text) { return text.getBytes(StandardCharsets.UTF_8); }
    private static byte[] spaces(int length) {
        byte[] bytes = new byte[length];
        Arrays.fill(bytes, (byte) ' ');
        return bytes;
    }
    private static synchronized void equal(Object expected, Object actual) {
        check(expected.equals(actual), "expected " + expected + ", got " + actual);
    }
    private static synchronized void check(boolean condition, String message) {
        assertions++;
        if (!condition) throw new AssertionError(message);
    }
}
