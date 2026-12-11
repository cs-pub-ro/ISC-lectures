---
routerMode: hash
download: 'slides.pdf'
theme: ../../isc-theme
colorSchema: light
selectable: false
touying:
  preset: isc
title: Lecture 10 — Remote Network Security, Tunnels
info: |
  ## ISC — Lecture 10 · Remote Network Security & Tunnels
  [ocw.cs.pub.ro/courses/isc](https://ocw.cs.pub.ro/courses/isc)
transition: slide-left
src: ../_shared/intro.md#1
---
---
layout: cover
title: "Lecture 10: Remote Network Security, Tunnels"
subtitle: "IPsec, TLS/SSH, OpenVPN, WireGuard"
---

::default::

<!--
Welcome students; today: how to securely connect to remote networks.
-->

---

# Content

- IPsec
- TLS / SSH
- OpenVPN / WireGuard

---

# VPN topologies

<v-clicks>

- **Remote-access VPNs:**
  - Remote users requiring access to a private networks
  - VPN parameters are **dynamically negotiated**
  - Can be established **on-demand**
 
- **Site-to-site VPNs:**
  - **Persistent** + remote connectivity between 2+ networks
  - Usually configured between two network devices (routers/firewalls)
  - Each end of the tunnel acts as a **gateway** for its networks

</v-clicks>

---

# OSI layer encapsulation

- **What layer does the tunnel carry?**
  - **L2** — L2TP, OpenVPN (`tap`)
  - **L3** — IPsec, WireGuard, OpenVPN (`tun`)
  - **L4/L7** — SSH port forwarding, TLS
- **...and what does it ride on?** — usually UDP or TCP, sometimes IP directly (we'll see...)

---
layout: section
---
::right::

# IP Security (IPsec)

---

# IPsec

- Secures traffic at **L3**: encrypts +/ authenticates **IP packets**, transparent to applications
- **Open IETF standard** - no single vendor, interop by design
  - But the sheer number of parameters that must be matched makes configuration challenging

<v-clicks>

- Reuses existing crypto (AES-GCM, HMAC, ECDH)
- Two modes: **transport** (host ↔ host) and **tunnel** (gateway ↔ gateway)
- Building block for site-to-site / remote-access VPNs and **Zero Trust** segmentation

</v-clicks>

<span class="text-md opacity-60">**RFCs**: 4301 (architecture) · 4302 (AH) · 4303 (ESP) · 7296 (IKEv2)</span>

---
layout: two-cols
class: cols-40-60
---

# AH vs ESP

<v-click><b>AH</b> - Authenticated Header</v-click><br />
<v-click><b>ESP</b> - Encapsulating Security Payload</v-click>
<v-click>

|  | **AH** | **ESP** |
| - | ------ | ------- |
| IP protocol | **51** | **50** |
| Confidentiality | ✗ | ✓ |
| Integrity + auth | ✓ | ✓ |
| Survives NAT? | ✗ | with NAT-T |

- **AH** also includes the IP header (which is why NAT breaks)
- **ESP** is what everyone actually deploys

</v-click>

::right::

<div class="img-col">
<div v-click="1">
<img src="./images/ipsec_ah_header_format.svg" style="width: 22em;" />
<em>AH - integrity + authentication only</em>
</div>
<div v-click="2">
<img src="./images/ipsec_esp_packet_format.svg" style="width: 22em;" />
<em>ESP - payload encrypted, packet authenticated</em>
</div>
</div>

<style>
table { font-size: 0.85em; margin: 1em 0; }
</style>

---
layout: two-cols
class: cols-40-60
---

# Tunnel vs transport mode

- **Transport** — host ↔ host: only the L4 payload is encrypted
- **Tunnel** — gateway ↔ gateway: the **whole original packet** is encapsulated
- Tunnel is the go-to for VPNs, transport for host-to-host IPsec

::right::

<div class="img-col">
<img src="./images/ipsec_modes.svg" />
</div>

---

# Security Associations (SAs)

<v-clicks>

- An **SA** = the parameters + keys protecting **one direction** of **one protocol**
- Identified by a tuple: **SPI** (Security Parameters Index) + destination IP + protocol (AH/ESP)
- **SPD**: *what* to protect (selectors: src/dst, ports) and in which mode
  - e.g., `ip xfrm policy` on Linux
- **SAD**: *how*: SPI → keys, algorithms, sequence numbers
  - e.g., `ip xfrm state` (same ^)
  - plus **anti-replay window**, checked against each packet's sequence number!
- SAs are either configured manually or established by **IKE**

</v-clicks>
<div class="img-col" v-click="4">

```mermaid {theme: 'isc-cartoon', scale: 0.6}
flowchart TD
  subgraph inb["Inbound"]
    direction LR
    i1["ESP"] --> i2["SAD<br/><em>SPI</em>"] --> i3["SPD<br/><em>check</em>"]
  end
  subgraph out["Outbound"]
    direction LR
    o1["SPD<br/><em>what</em>"] --> o2["SAD<br/><em>how</em>"] --> o3["ESP"]
  end
```

</div>

---
layout: two-cols
class: cols-65-35
---

# IKEv2 - negotiating the SAs

<v-clicks>

- **Internet Key Exchange**, v2
- **IKE\_SA\_INIT** creates the **SA** (control channel):
  * _crypto suites, DH values, nonces_
- **IKE\_AUTH** authenticates the peers
  * creates the first **child SA** (data channel)
  * PSK / certificates / EAP, **ephemeral DH** -> perfect forward secrecy
- **CREATE\_CHILD\_SA** / **INFORMATIONAL**
  * rekey, delete, detect dead peers

</v-clicks>

::right::

<div class="img-col" v-click="2">

```mermaid {theme: 'isc-cartoon', scale: 0.6}
sequenceDiagram
  participant I as Initiator
  participant R as Responder
  I->>R: IKE_SA_INIT
  R->>I: IKE_SA_INIT
  I->>R: IKE_AUTH
  R->>I: IKE_AUTH
  I->>R: CREATE_CHILD_SA
```

</div>

---

# IPsec in practice

- **NAT** rewrites addresses/ports - AH's IP-header hash no longer matches => ESP breaks too
  - **NAT-T**: IKE starts on **UDP 500**, then everything moves to **UDP 4500** (4-byte non-ESP marker)
  - NAT is detected in IKE via **hashed NAT\_DETECTION\_SOURCE/DESTINATION\_IP** payloads
- Overhead (ESP ≈ 50-73 B) -> **MTU / MSS clamping**
- **RFC 8229** - fallback over TCP where only TCP passes

---

# Layer 2 tunneling

- **Why L2?**
  - To be in the same network / broadcast domain (e.g., TVs / printers / sound systems / IoT devices)

<v-clicks>

- **Cisco L2F + Microsoft PPTP** — encapsulate PPP packets
  - Proprietary, auth & encryption easily broken (MPPE)
- **L2TP** — no encryption, use with **IPsec**
  - Only PPP data frames!
- **L2TPv3** — able to encapsulate Ethernet etc.

</v-clicks>

---
layout: section
---

# TLS

---

# L7 secure tunnel: SSL / TLS

<v-clicks>

- **Secure Sockets Layer** (Netscape) / **Transport Layer Security** (IETF successor)
- Now an IETF standard (**RFC 2246**, TLS 1.0 — Jan '99; current: **TLS 1.3**, RFC 8446)
- Used by most L7 protocols (HTTPS, SMTPS, IMAPS, databases etc.) — but **not SSH**!
- Protocol for using one or two public/private keys (optionals):
  - to authenticate a server to a client
  - and by requiring a client key to authenticate the client to the server
- Establish a **shared symmetric key** (the session key)
- Provides **authentication, message integrity and confidentiality**
- Target of numerous attacks (downgrade, POODLE, CRIME, BEAST - some TBD)

</v-clicks>

---

# TLS architecture

- Used to protect communication in a **client-server** scenario
- TLS components:
  - **Record layer**: encrypts and authenticates data (supports fragmentation/<del>compression</del>)
  - **Handshake protocol**: chooses crypto blocks and authenticates peers
  - **Alert protocol**: protocol management (errors, closure)
  - **ChangeCipherSpec**: switch to the newly negotiated keys

<div class="img-col" style="margin-top: 0;">
<img src="./images/tls_stack.svg" />
</div>

---

# TLS handshake - the conversation

<v-clicks>

- Hi, what crypto blocks can we use? *(ClientHello)*
- What about these crypto blocks? *(ServerHello)*
- Let's create a key for encryption using DH *(Server Key Exchange)*
- Btw here is my certificate *(ServerCertificate)*
- OK, if you want I can also authenticate using a certificate *(Client Auth)*
- All good, let's encrypt *(Server & Client)*

</v-clicks>

---
layout: two-cols
class: cols-50-50
---

# TLS 1.3 & mutual TLS

- **1-RTT** handshake (2-RTT in TLS 1.2); **0-RTT** resumption for repeat connections — replay risk!
- **AEAD only** (AES-GCM, ChaCha20-Poly1305) + HKDF: no static RSA, no CBC, no compression
- Handshake is **encrypted** after `ServerHello` — only SNI stays in the clear
- **mTLS** — the client also presents a certificate and the server verifies it

::right::

<div class="img-col">

```mermaid {theme: 'isc-cartoon', scale: 0.55}
flowchart LR
  subgraph v12["TLS 1.2 — 2 RTT"]
    direction LR
    a1["ClientHello"] --> a2["ServerHello<br/><em>Cert, key exchange</em>"] --> a3["Finish"] --> a4["data"]
  end
  subgraph v13["TLS 1.3 — 1 RTT"]
    direction LR
    b1["ClientHello<br/><em>+ key share</em>"] --> b2["ServerHello<br/><em>+ key share, Cert</em>"] --> b3["data"]
  end
```

</div>

---
layout: two-cols
class: cols-60-40
---

# TLS downgrade attack

- classic **POODLE** variant: a MITM strips 1.2/1.1 from the ClientHello until the client falls back to SSL 3.0
- **TLS 1.3** introduces a **downgrade sentinel**: when a server that supports 1.3 falls back to 1.2/1.1, it sets the last 8 bytes of `ServerHello.random` to `DOWNGRD\x01` / `DOWNGRD\x00`
  * The **client** checks this value — if it offered 1.3 and sees the sentinel, the handshake was tampered with
  * It is covered by the **handshake transcript hash**, so it cannot be forged by a MITM

::right::

<div class="img-col">
<img src="./images/tls_downgrade_poodle_attack.png" />
<em>POODLE — MITM forces SSL 3.0 fallback<br />
<a href="https://www.acunetix.com/blog/articles/tls-vulnerabilities-attacks-final-part/">acunetix.com — TLS vulnerabilities</a>
</em>
</div>

---
layout: two-cols
---

# TLS CRIME attack

- **Compression Ratio Info-leak Made Easy**
- Compression algorithm replaces repeated byte sequences with a pointer to the first instance of that sequence (so the attacker adds **one character at a time**)
- Requires the attacker to inject its guess into the *same* compression context (e.g. a cookie + the request body)

::right::

<div class="img-col">
<img src="./images/tls_crime_leak.svg" />
<em>same request, two guesses — only the ciphertext length differs</em>
</div>

---
layout: section
---

# SSH

---
layout: two-cols
---

# SSH architecture

- Used for **secure remote access** + **SFTP** + port forwarding
- Protocols:
  - **RFC 4251** — SSH Protocol Architecture
  - **RFC 4253** — SSH Transport Layer Protocol — **NOT TLS, has its own protocol!**
  - **RFC 4252** — SSH Authentication Protocol
  - **RFC 4254** — SSH Connection Protocol
    - Channel Multiplexing
    - Port forwarding, **SOCKS proxy**

::right::

<div class="img-col">
<img src="./images/ssh_architecture.svg" />
<em>many channels, one connection</em>
</div>

---

# SSH — the conversation

<v-clicks>

- Hi, who are you? — to get the banner *(Transport Layer)*
- What about these crypto blocks? *(Transport Layer)*
- Here is my public key *(Transport Layer)*
- All good, let's use DH to create a key and a session ID *(Transport Layer)*
- Oh, btw I want to authenticate, how can I do that? *(User Authentication Protocol)*
- I can do passwords, keys, etc. *(User Authentication Protocol)*
- OK, let's do keys, here is my proof

</v-clicks>

---

# SSH — Connection Protocol

<v-clicks>

- Now that we have a secure channel, let's open a shell
- Done
- Execute this command
- Here is the result
- Cool, let's open a new channel
- Done
- Perfect, let's use this channel for **port forwarding**

</v-clicks>

---

# SSH — port forwarding

- **Local** (`-L`) — *you* listen, the **server** connects to the destination
- **Remote** (`-R`) — the **server** listens, *you* connect (works through NAT/firewall)
- **Dynamic** (`-D`) — SOCKS proxy on your side; the application picks the destination
- **Jump** (`-J` / `ProxyJump`) — chain through a bastion host

<div class="img-col">

```mermaid {theme: 'isc-cartoon', scale: 0.62}
flowchart LR
  subgraph R["-R  remote"]
    direction LR
    r1["ssh server<br/><em>listens :P</em>"] --> r2["ssh client"] --> r3["target :P<br/><em>behind you</em>"]
  end
  subgraph L["-L  local"]
    direction LR
    l1["app"] --> l2["localhost :P<br/><em>ssh client</em>"] --> l3["ssh server"] --> l4["target :P"]
  end
```

</div>

---
layout: two-cols
---

# Chisel

**TCP/UDP tunnel, transported over HTTP, secured via SSH** :)

- Useful when only HTTP(S) egress is allowed (proxies, captive portals)
  * _Clients can create multiple tunnel endpoints over one TCP connection_
  * _Clients can optionally pass through SOCKS or HTTP CONNECT proxies_


::right::

<div class="img-col">
<img src="./images/chisel_architecture.png" />
<em><a href="https://github.com/jpillora/chisel">github.com/jpillora/chisel</a></em>
</div>

---
layout: section
---

# Modern VPNs

---

# OpenVPN

<v-clicks>

- Easy to set up!
- A userspace process over **UDP/TCP 1194**, not tied to the OS kernel
- Uses **TLS** (OpenSSL) for its **control channel**; data packets use OpenVPN's own framing with the negotiated cipher
- Authentication: pre-shared keys / user & password / certificates
- Server/admin generates embedded **.ovpn file** containing client key + certificate, client imports it!
- Mobile OS support (iOS + Android apps)
- May tunnel **L3 packets** (`tun`) or **L2 frames** (`tap` / bridge)!

</v-clicks>

---
layout: two-cols
class: cols-52-48
---

# OpenVPN - setup & clients

<v-clicks>

- **requires PKI**: a private **CA** issues the server cert and **one cert per client**
- Server verifies the **client certificate** → **mutual authentication**
- The cert **CN identifies the user** (per-client config, fixed IP)
- **tls-crypt / tls-auth**: HMAC on the control channel, unauthenticated handshakes are dropped (DoS)
- Revocation = **CRL** or short expiry

</v-clicks>

::right::

<div v-click="1" style="padding: 1em; font-size: 0.9em;">

```ini
client
remote vpn.example.com 1194 udp

<ca>      … the CA certificate …
<cert>    … client cert (CN=alice) …
<key>     … client private key …
<tls-crypt> … static HMAC key …
```

<em>one file — trust anchor, identity and endpoint in a single profile</em>
</div>

---

# WireGuard

<v-clicks>

- **Noise** protocol framework (**Noise\_IK** handshake)
- Modern & fast cryptographic algorithms:
  - **X25519** (Curve25519) for key exchange
  - **ChaCha20-Poly1305** for symmetric encryption + MAC (Daniel J. Bernstein)
  - **BLAKE2s** for hashing, **HKDF** for key derivation
- Key model: one static public key per peer; `AllowedIPs` is both the routing table and the ACL
- Somewhat easy to set up for Linux enthusiasts :D
- Very popular, mobile (Android & iOS) support!
- Encapsulation over **UDP**, **L3 tunneling** only :(
- Vendor support is improving — most firewall/NGFW vendors now have WireGuard interop, but proprietary IPsec/SSL VPN stacks are still the norm in enterprise

</v-clicks>

---

# IPsec vs OpenVPN vs WireGuard

|  | **IPsec** | **OpenVPN** | **WireGuard** |
| - | --------- | ----------- | ------------- |
| Payload | L3 | L2 (`tap`) or L3 (`tun`) | L3 |
| Transport | IP 50/51, UDP 4500 | UDP / TCP 1194 | UDP |
| Keying | IKEv2 — PSK, certs, EAP | TLS — certs, PSK, user/pass | Noise\_IK — static keys |
| Where it runs | kernel (XFRM) or hardware | userspace | kernel, ~4k LoC |
| Setup effort | high (SAs, policy, IKE) | medium (`.ovpn` bundle) | low (keys + `AllowedIPs`) |
| Best for | site-to-site, interop | legacy, TCP-only nets, granular auth | speed, mobile, simple mesh |

<style>
table { font-size: 0.72em; }
table td { padding: 0.2em 0.4em; }
</style>

---

# Recap - tunnels vs transport

| Protocol | Tunnels (payload) | Rides on | Crypto / keying |
| -------- | ----------------- | -------- | --------------- |
| **L2TP** | L2 frames (PPP; Ethernet in v3) | UDP 1701 | none — pair with IPsec |
| **IPsec tunnel** | whole IP packet (L3) | IP proto, ESP/AH, UDP 4500 with NAT-T | IKEv2 |
| **IPsec transport** | L4 segment (IP header kept) | IP proto 50 / 51 | IKEv2 |
| **WireGuard** | whole IP packet (L3) | UDP | Noise\_IK: X25519, ChaCha20-Poly1305, BLAKE2s |
| **OpenVPN** | L3 (`tun`) or L2 (`tap`) | UDP / TCP 1194 | TLS control channel + symmetric data channel |
| **TLS** | L7 application stream | TCP (DTLS: UDP) | TLS handshake, X.509 |
| **SSH** | L7 (shell, SFTP) + L4 (port forwarding, SOCKS) | TCP 22 | SSH KEX (ECDH) + host keys |

<style>
table { font-size: 0.7em; }
table td { padding: 0.2em 0.4em; }
</style>

---

# Cloud-based tunnel services

<v-clicks>

- **Commercial VPNs** (NordVPN, ProtonVPN, ExpressVPN etc.)
  - privacy / bypassing geo-blocking
- **Cloud interconnection** for business networks
  - Connect servers in hybrid clouds
  - Google Cloud VPN, AWS VPN, Cloudflare Tunnel etc.
  - Tailscale / Headscale etc. based on modern Wireguard!
- **Ingress tunnels** (i.e., port forwarding)
  - Bypass NAT restrictions / hide IP / add firewall
  - Reverse SSH, Cloudflare Tunnel, ngrok, Pinggy.io etc.

</v-clicks>

---

# Cloudflare Tunnels

- `cloudflared` creates tunnels by establishing an **outbound** connection to the Cloudflare edge servers (works behind CGNAT!)
  - The CDN maps a **public hostname → tunnel → local port**; requests travel back **inside** that connection
- **Access policies** (SSO, OTP) in front of the hostname → VPN-less **ZTNA**
- Easy as: `cloudflared tunnel --url http://localhost:8080`
- Caveat: the edge **terminates TLS** - the provider sees plaintext, same trust question as any exit node

<div class="img-col" style="margin-top: 0;">
<img src="./images/cloudflared_tunnel.svg" />
</div>

<span class="text-sm opacity-60">[Cloudflare One — connect networks](https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/)</span>

---

# Anonymization: VPNs vs onion routing

- A VPN **moves trust**, it does not remove it: one provider now sees **who you are and where you go**
- **Tor** - onion routing over 3 hops (**guard → middle → exit**); each node learns only its neighbours
- Cost: latency; the exit sees plaintext unless it is HTTPS; **traffic correlation** still works

<div class="img-col">
<img src="./images/anonymity_vpn_vs_tor.svg" />
</div>

---

# What a VPN does *not* protect

- **The endpoints** — a VPN secures the path, not your (possibly compromised) device
- **A malicious exit node** — it terminates the tunnel and sees plaintext (commercial VPNs!)
- **DNS leaks** — queries sent outside the tunnel reveal what you visit
- **Split tunneling** — some traffic deliberately bypasses the VPN (policy tradeoff)
- **Metadata** — who talks to whom, when, how much (and SNI, unless ECH is used)

---
layout: end
class: text-center
---

# Thank you

**Further reading:**
*Computer Security and the Internet: Tools and Jewels* — Paul C. van Oorschot (Springer, 2021)

[people.scs.carleton.ca/~paulv/toolsjewels.html](https://people.scs.carleton.ca/~paulv/toolsjewels.html)
