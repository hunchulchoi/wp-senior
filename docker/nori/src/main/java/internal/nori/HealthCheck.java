package internal.nori;

import java.net.HttpURLConnection;
import java.net.URI;

/** JRE-only Docker health probe; no curl or extra runtime packages. */
public final class HealthCheck {
    public static void main(String[] args) {
        HttpURLConnection connection = null;
        int exit = 1;
        try {
            connection = (HttpURLConnection) URI.create("http://127.0.0.1:8080/health").toURL().openConnection();
            connection.setConnectTimeout(2000);
            connection.setReadTimeout(2000);
            if (connection.getResponseCode() == 200) exit = 0;
        } catch (Exception ignored) {
            // Docker uses the exit code; do not print request data or configuration.
        } finally {
            if (connection != null) connection.disconnect();
        }
        System.exit(exit);
    }
}
