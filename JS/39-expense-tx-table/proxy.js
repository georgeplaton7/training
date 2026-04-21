const http = require("http");
const https = require("https");
const { URL } = require("url");

const PORT = 3001;
const API_BASE = "https://www.expensify.com/api/v1";

http.createServer((req, res) => {
    // CORS headers — allow browser requests
    res.setHeader("Access-Control-Allow-Origin", "*");
    res.setHeader("Access-Control-Allow-Methods", "POST, OPTIONS");
    res.setHeader("Access-Control-Allow-Headers", "Content-Type");

    if (req.method === "OPTIONS") {
        res.writeHead(204);
        res.end();
        return;
    }

    // Read the incoming body
    let body = "";
    req.on("data", (chunk) => { body += chunk; });
    req.on("end", () => {
        const targetUrl = new URL(API_BASE + req.url);

        const options = {
            hostname: targetUrl.hostname,
            path: targetUrl.pathname + targetUrl.search,
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded",
                "expensifyengineeringcandidate": "GeorgePlaton",
                "Content-Length": Buffer.byteLength(body),
            },
        };

        const proxyReq = https.request(options, (proxyRes) => {
            res.writeHead(proxyRes.statusCode, proxyRes.headers);
            proxyRes.pipe(res);
        });

        proxyReq.on("error", (err) => {
            res.writeHead(500);
            res.end(JSON.stringify({ error: err.message }));
        });

        proxyReq.write(body);
        proxyReq.end();
    });
}).listen(PORT, () => {
    console.log(`Proxy running at http://localhost:${PORT}`);
});
