math.randomseed(os.time())

local ffi = require("ffi")
ffi.cdef[[
  int usleep(unsigned int usec);
]]

local counter = 0
local sources = { "forms", "payments", "status" }
local headers = {
  ["Content-Type"] = "application/json",
}

local target_rpm = tonumber(os.getenv("TARGET_RPM") or "0") or 0
local sleep_us = 0

if target_rpm > 0 then
  sleep_us = math.floor((60 * 1000000) / target_rpm)
end

local function iso8601_utc()
  return os.date("!%Y-%m-%dT%H:%M:%SZ")
end

local function build_forms_payload(id)
  return string.format(
    '{"submission_id":"sub-%s","submitted_at":"%s","form_id":"contact-us","fields":{"email":"load-%s@example.com","name":"Load Test"}}',
    id,
    iso8601_utc(),
    id
  )
end

local function build_payments_payload(id)
  return string.format(
    '{"payment_id":"pay-%s","occurred_at":"%s","amount":199.99,"currency":"USD","customer":{"id":"cus-%s","email":"payer-%s@example.com"},"status":"succeeded"}',
    id,
    iso8601_utc(),
    id,
    id
  )
end

local function build_status_payload(id)
  return string.format(
    '{"notification_id":"not-%s","entity_id":"shipment-%s","state":"delivered","changed_at":"%s","metadata":{"carrier":"ups","region":"us-east"}}',
    id,
    id,
    iso8601_utc()
  )
end

request = function()
  if sleep_us > 0 then
    ffi.C.usleep(sleep_us)
  end

  counter = counter + 1

  local source = sources[((counter - 1) % #sources) + 1]
  local unique_id = tostring(counter) .. "-" .. tostring(os.time())
  local body

  if source == "forms" then
    body = build_forms_payload(unique_id)
  elseif source == "payments" then
    body = build_payments_payload(unique_id)
  else
    body = build_status_payload(unique_id)
  end

  return wrk.format("POST", "/api/webhooks/" .. source, headers, body)
end
