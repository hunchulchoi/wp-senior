package internal.nori;

import com.sun.net.httpserver.HttpExchange;
import com.sun.net.httpserver.HttpServer;
import java.io.IOException;
import java.io.InputStream;
import java.net.InetSocketAddress;
import java.nio.ByteBuffer;
import java.nio.charset.CharacterCodingException;
import java.nio.charset.CodingErrorAction;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.List;
import java.util.concurrent.ArrayBlockingQueue;
import java.util.concurrent.Semaphore;
import java.util.concurrent.SynchronousQueue;
import java.util.concurrent.ThreadPoolExecutor;
import java.util.concurrent.TimeUnit;
import org.apache.lucene.analysis.TokenStream;
import org.apache.lucene.analysis.ko.KoreanAnalyzer;
import org.apache.lucene.analysis.ko.KoreanPartOfSpeechStopFilter;
import org.apache.lucene.analysis.ko.KoreanTokenizer;
import org.apache.lucene.analysis.tokenattributes.CharTermAttribute;

/** Private Docker-network service; the composing application must not publish its port. */
public final class NoriService implements AutoCloseable {
    static final int MAX_BODY_BYTES = 64 * 1024;
    static final int WORKERS = 4;
    private static final ThreadLocal<Boolean> REJECTED = new ThreadLocal<>();
    private final KoreanAnalyzer analyzer = new KoreanAnalyzer(null, KoreanTokenizer.DecompoundMode.MIXED,
            KoreanPartOfSpeechStopFilter.DEFAULT_STOP_TAGS, false);
    private final Semaphore admission = new Semaphore(WORKERS);
    // No pending task queue. HttpServer's executor receives an opaque Runnable, not an exchange.
    // It parses headers BEFORE the handler, so never execute it on the HTTP dispatcher.
    // A separate bounded pool returns 503; beyond its bounds HttpServer closes the connection.
    private final ThreadPoolExecutor rejectionExecutor = new ThreadPoolExecutor(2, 2, 0,
            TimeUnit.SECONDS, new ArrayBlockingQueue<>(8), new ThreadPoolExecutor.AbortPolicy());
    private final ThreadPoolExecutor executor = new ThreadPoolExecutor(WORKERS, WORKERS, 0,
            TimeUnit.SECONDS, new SynchronousQueue<>(), (task, pool) -> {
                if (!pool.isShutdown()) {
                    rejectionExecutor.execute(() -> {
                        REJECTED.set(Boolean.TRUE);
                        try { task.run(); }
                        finally { REJECTED.remove(); }
                    });
                }
            });
    private final HttpServer server;

    public NoriService(InetSocketAddress address) throws IOException {
        // JDK HttpServer deadlines also bound clients that send an unfinished body/header.
        System.setProperty("sun.net.httpserver.maxReqTime", "10");
        System.setProperty("sun.net.httpserver.maxRspTime", "10");
        System.setProperty("sun.net.httpserver.maxIdleConnections", "16");
        // Never drain an unread/unfinished body on the dispatcher when rejecting overload.
        System.setProperty("sun.net.httpserver.drainAmount", "0");
        System.setProperty("jdk.httpserver.maxConnections", "128");
        server = HttpServer.create(address, 32);
        server.setExecutor(executor);
        server.createContext("/", this::handle);
    }

    public static void main(String[] args) throws IOException {
        NoriService service = new NoriService(new InetSocketAddress("0.0.0.0", 8080));
        Runtime.getRuntime().addShutdownHook(new Thread(service::close, "nori-shutdown"));
        service.start();
        System.out.println("Nori 9.12.3 listening on internal port 8080");
    }

    public void start() { server.start(); }
    int port() { return server.getAddress().getPort(); }
    int activeRequests() { return WORKERS - admission.availablePermits(); }
    int rejectedRequestsInFlight() { return rejectionExecutor.getActiveCount(); }

    List<String> analyze(String text) throws IOException {
        List<String> tokens = new ArrayList<>();
        // KoreanAnalyzer includes the POS stop filter, Hanja reading-form filter and lowercase filter.
        // Analyzer reuses token streams per thread; each stream must always be reset/end/closed.
        try (TokenStream stream = analyzer.tokenStream("text", text)) {
            CharTermAttribute term = stream.addAttribute(CharTermAttribute.class);
            stream.reset();
            while (stream.incrementToken()) tokens.add(term.toString());
            stream.end();
        }
        return tokens;
    }

    private void handle(HttpExchange exchange) throws IOException {
        boolean admitted = false;
        try {
            if (Boolean.TRUE.equals(REJECTED.get()) || !admission.tryAcquire()) {
                exchange.getResponseHeaders().set("Retry-After", "1");
                reply(exchange, 503, "{\"error\":\"busy\"}");
                return;
            }
            admitted = true;
            String path = exchange.getRequestURI().getPath();
            if (!path.equals("/health") && !path.equals("/analyze")) {
                reply(exchange, 404, "{\"error\":\"not_found\"}");
                return;
            }
            String method = path.equals("/health") ? "GET" : "POST";
            if (!exchange.getRequestMethod().equals(method)) {
                exchange.getResponseHeaders().set("Allow", method);
                reply(exchange, 405, "{\"error\":\"method_not_allowed\"}");
                return;
            }
            if (path.equals("/health")) {
                reply(exchange, 200, "{\"status\":\"ok\"}");
                return;
            }
            if (!validContentType(exchange.getRequestHeaders().getFirst("Content-Type"))) {
                reply(exchange, 415, "{\"error\":\"expected_utf8_text_plain\"}");
                return;
            }
            // Read at most limit+1 even when Content-Length is known. Rejecting before
            // consuming a bounded body can reset the socket while the client writes,
            // discarding the 413 response on Java 17.
            byte[] bytes = readBody(exchange.getRequestBody());
            String text = StandardCharsets.UTF_8.newDecoder()
                    .onMalformedInput(CodingErrorAction.REPORT).onUnmappableCharacter(CodingErrorAction.REPORT)
                    .decode(ByteBuffer.wrap(bytes)).toString();
            reply(exchange, 200, tokensJson(analyze(text)));
        } catch (BodyTooLarge exception) {
            reply(exchange, 413, "{\"error\":\"body_too_large\"}");
        } catch (CharacterCodingException | IllegalArgumentException exception) {
            reply(exchange, 400, "{\"error\":\"invalid_request\"}");
        } catch (IOException exception) {
            if (exchange.getResponseCode() == -1) reply(exchange, 500, "{\"error\":\"analysis_failed\"}");
        } finally {
            exchange.close();
            if (admitted) admission.release();
        }
    }

    private static boolean validContentType(String contentType) {
        if (contentType == null) return false;
        String[] parts = contentType.split(";", -1);
        if (!parts[0].trim().equalsIgnoreCase("text/plain")) return false;
        boolean charsetSeen = false;
        for (int i = 1; i < parts.length; i++) {
            String[] pair = parts[i].trim().split("=", 2);
            if (pair.length != 2) return false;
            if (pair[0].trim().equalsIgnoreCase("charset")) {
                if (charsetSeen) return false;
                charsetSeen = true;
                String value = pair[1].trim();
                if (value.startsWith("\"") && value.endsWith("\"") && value.length() >= 2)
                    value = value.substring(1, value.length() - 1);
                if (!value.equalsIgnoreCase("UTF-8")) return false;
            }
        }
        return true;
    }

    static byte[] readBody(InputStream body) throws IOException {
        byte[] bytes = body.readNBytes(MAX_BODY_BYTES + 1);
        if (bytes.length > MAX_BODY_BYTES) throw new BodyTooLarge();
        return bytes;
    }

    static final class BodyTooLarge extends IOException {
        private static final long serialVersionUID = 1L;
    }

    static String tokensJson(List<String> tokens) {
        StringBuilder json = new StringBuilder("{\"tokens\":[");
        for (int index = 0; index < tokens.size(); index++) {
            if (index > 0) json.append(',');
            json.append('"');
            String token = tokens.get(index);
            for (int i = 0; i < token.length(); i++) {
                char c = token.charAt(i);
                switch (c) {
                    case '"' -> json.append("\\\"");
                    case '\\' -> json.append("\\\\");
                    case '\n' -> json.append("\\n");
                    case '\r' -> json.append("\\r");
                    case '\t' -> json.append("\\t");
                    default -> {
                        if (c < 0x20) json.append(String.format("\\u%04x", (int) c));
                        else json.append(c);
                    }
                }
            }
            json.append('"');
        }
        return json.append("]}").toString();
    }

    private static void reply(HttpExchange exchange, int status, String json) throws IOException {
        byte[] bytes = json.getBytes(StandardCharsets.UTF_8);
        exchange.getResponseHeaders().set("Content-Type", "application/json; charset=UTF-8");
        exchange.getResponseHeaders().set("Cache-Control", "no-store");
        if (status != 200) exchange.getResponseHeaders().set("Connection", "close");
        if (exchange.getRequestMethod().equals("HEAD")) exchange.sendResponseHeaders(status, -1);
        else {
            exchange.sendResponseHeaders(status, bytes.length);
            exchange.getResponseBody().write(bytes);
        }
    }

    @Override public void close() {
        server.stop(1);
        executor.shutdownNow();
        rejectionExecutor.shutdownNow();
        try {
            boolean stopped = executor.awaitTermination(5, TimeUnit.SECONDS);
            rejectionExecutor.awaitTermination(5, TimeUnit.SECONDS);
            if (stopped) analyzer.close();
        } catch (InterruptedException exception) {
            Thread.currentThread().interrupt();
        }
    }
}
