// Verify a Woo Webhook Relay request in Node/Express (raw body required).
import crypto from "node:crypto";
import express from "express";

const app = express();
app.post("/woo", express.raw({ type: "application/json" }), (req, res) => {
  const expected = "sha256=" + crypto.createHmac("sha256", process.env.RELAY_SECRET).update(req.body).digest("hex");
  const given = req.get("x-relay-signature") ?? "";
  const ok = given.length === expected.length && crypto.timingSafeEqual(Buffer.from(given), Buffer.from(expected));
  if (!ok) return res.sendStatus(401);
  const event = JSON.parse(req.body);
  console.log(event.event, event.order.number, event.order.total);
  res.sendStatus(200);
});
app.listen(3000);
