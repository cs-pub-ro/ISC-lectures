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

- **Remote-access VPNs:**
  - Remote users requiring access to a private networks
  - VPN parameters are **dynamically negotiated**
  - Can be established **on-demand**
 
- **Site-to-site VPNs:**
  - **Persistent** + remote connectivity between 2+ networks
  - Usually configured between two network devices (routers/firewalls)
  - Each end of the tunnel acts as a **gateway** for its networks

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

# IPsec RFCs

- IPsec is an **IETF standard**
- Collection of open standards that describe how to secure IP packets
- **RFC 4301** — Generic architecture
  - Defines **Security Associations (SAs)**, placeholders for **AH** and **ESP**
- **RFC 4302** — IP **AH** definition
- **RFC 4303** — IP **ESP** definition
- **RFC 7296** — Internet Key Exchange Protocol Version 2 (**IKEv2**)
- **RFC 4835** — Cryptographic algorithms (obsoletes RFC 4305)

---

# IPsec architecture

- Relies on existing algorithms to provide:
  - Data **confidentiality & integrity**
  - **Authentication**
  - Secure **key exchange** (freshness, forward secrecy)
- Can be used **peer-2-peer** (transport) or **gateway-2-gateway** (tunnel)
- Building block for **Zero Trust** network segmentation

---

# IPsec — cryptographic blocks

- Algorithms that provide **confidentiality** (encryption):
  - Examples: DES/3DES (deprecated), AES, SEAL
- Algorithms that ensure **integrity**:
  - Examples: HMAC (MD5/SHA)
- …or both: **AES-GCM**, **ChaCha20-Poly1305** etc.
- Algorithms that define the **authentication** method:
  - Examples: pre-shared keys (PSK) or digitally signed using RSA
- The mechanism to securely communicate a **shared key**:
  - Several DH (Diffie-Hellman) groups / **ECDH**

---

# IPsec SA

- A **security association (SA)** is a set of policy and key(s) used to protect information
- Different SAs for **inbound** and **outbound** traffic
- A security association is uniquely identified by a tuple:
  - a **Security Parameter Index (SPI)**
  - an **IP Destination Address**
  - a security protocol (**AH** or **ESP**) identifier
- The tuple is stored in the **Security association database (SAD)**

---

# Packet processing — outbound

- When a packet **leaves** the node we have to decide if IPsec should be applied
- **Security Policy Database (SPD)** — set of rules defining what traffic should be processed by IPsec
- A Security Policy identifies the traffic using a **selector** (e.g. ACL), 
  defines an **action** (e.g. protect with AH) and points to the **SA** (SPI) that implements it

```
Application -> SPD -> Match Policy -> Locate/Create SA -> Apply IPsec -> Transmit
```

---

# Packet processing — inbound

- **SPI** = 32-bit value used to uniquely identify each SA
- SPIs are assigned to each SA during the IKE phase
- When a packet **arrives** we look in the header (AH or ESP) for the SPI and process the packet using the keys in the **SAD**
- The **anti-replay window** is checked using the sequence number
- After decryption the (inner) packet is matched against the **SPD** to verify the policy was applied (e.g. ACL)

```
Receive Packet -> Check SPI in SAD -> Anti-replay -> Decrypt/Authenticate -> Check SPD -> Forward/Drop
```

---
layout: two-cols
---

# IPsec AH

- **RFC 4302** — IP Authentication Header
- IP protocol field **51**
- Provides **IP header and data integrity and authentication**
- Some *mutable* fields are **zeroed before hashing** and not protected (e.g. TOS/DSCP, flags, frag offset, TTL, header checksum, IP options)
- Uses a **Message Authentication Code** for integrity
- **Not working with NAT/PAT**

::right::

<div class="img-col">
<img src="./images/ipsec_ah_header_format.png" />
</div>

---
layout: two-cols
---

# IPsec ESP

- **RFC 4303** — IP Encapsulating Security Payload
- IP protocol field **50**
- Provides **Data Confidentiality, Integrity, Authenticity or none**

::right::

<div class="img-col">
<img src="./images/ipsec_esp_packet_format.png" />
</div>

---

# IPsec Tunnel vs Transport

- **Transport** mode is usually used between **2 hosts**
- **Tunnel** mode is usually the go-to solution between **gateways**

---

# IPsec mode storage

- **SPD** stores what mode to apply (transport vs tunnel)
- **SAD** stores how to apply the mode (crypto blocks to be used)

| Selector | Action | Mode | Protocol | Tunnel Endpoints |
| -------- | ------ | ---- | -------- | ---------------- |
| Src: 192.168.1.0/24 → Dst: 10.0.0.0/24 | PROTECT/ALLOW/DISCARD | Tunnel | ESP | Local: 192.168.1.1<br/>Remote: 203.0.113.1 |

| SPI | Mode | Protocol | Encryption | Integrity | Local Endpoint | Remote Endpoint |
| --- | ---- | -------- | ---------- | --------- | -------------- | --------------- |
| 0x48a1b2c3 | Tunnel | ESP | AES-256 + Key | HMAC-SHA2-256 + Key | 192.168.1.1 | 203.0.113.1 |

---

# Internet Key Exchange v2 (IKEv2)

- Someone needs to negotiate and provide keys to IPsec
- Historical keying frameworks: **ISAKMP** + Oakley (RFC 2408/2409) → **IKEv1**
- ...and **KINK** — Kerberized Internet **Negotiation of Keys** (RFC 4430)
- **IKEv2** (RFC 7296) — current standard, no ISAKMP, no Oakley
  - Negotiates, establishes and manages SAs
  - SA = peer IP + enc/auth parameters & keys!
  - Allows choosing of crypto blocks to be used (usually first round)
  - Provides keys to be used
  - Based on **ephemeral Diffie-Hellman** algorithms
- **Authenticate peers:**
  - Via **pre-shared keys (PSK)**, **digital certificates (RSA)** or **EAP**

---

# IKEv2 — exchanges

- **Initial exchange** (unauthenticated, 2 messages)
  - **IKE\_SA\_INIT** → **IKE\_SA\_INIT** response
  - Agrees on crypto suites, exchanges DH public values and nonces
- **IKE\_AUTH** (over the new IKE SA) = control channel
  - Authenticates the peers, creates the first IPsec SA
- Subsequent exchanges (using IKE\_SA):
  - **CREATE\_CHILD\_SA** — additional / rekeyed IPsec SAs (data channels)
  - **INFORMATIONAL** for SA management (delete, notify, DPD, etc.)

---

# IKEv2 — the conversation

<v-clicks>

- Hi, what crypto blocks can we use? *(IKE\_SA\_INIT)*
- What about these crypto blocks? *(IKE\_SA\_INIT)*
- Here is my DH public value A *(IKE\_SA\_INIT)*
- Cool, here is my DH public value B *(IKE\_SA\_INIT)*
- Here is a proof that I am Alice — {Alice} K' *(IKE\_AUTH)*
- Here is a proof that I am Bob — {Bob} K' *(IKE\_AUTH)*
- Here is what traffic I want to encrypt and how *(CREATE\_CHILD\_SA)*
- Cool, let's generate a new key to encrypt that traffic *(CREATE\_CHILD\_SA)*

</v-clicks>

---

# The NAT problem

- **AH** hashes the IP header and the TCP header and expects them to remain unaltered
- **NAT(PAT)** overwrites the layer 3 and 4 addresses and port numbers
- How do you solve this?
- Solution: **NAT-T** (NAT-Traversal or NAT-Transparency)
  - IKE runs on **UDP 500**; NAT-T moves it to **UDP 4500** (a 4-byte non-ESP marker separates IKE from ESP)
  - In IKE Phase 1, each peer sends **NAT\_DETECTION\_SOURCE\_IP / NAT\_DETECTION\_DESTINATION\_IP** notify payloads — hashes of its own view of IP address + port
  - Each side compares with a locally computed hash → a mismatch means a **NAT router in between**
- NAT-T **encapsulates ESP in a UDP header** (port 4500)
- **RFC 8229** — IKE/ESP over **TCP**, for paths that only pass TCP
  - E.g., if network policy / an IPS allows only TCP

---

# L2F, PPTP, L2TP

- **Why Layer 2?**
  - To be in the same network / broadcast domain (e.g., TVs / printers / sound systems / IoT devices)
- **Cisco L2F + Microsoft PPTP** — encapsulate PPP packets
  - Proprietary, auth & encryption easily broken (MPPE)
- **L2TP** — no encryption, use with **IPsec**
  - Only PPP data frames!
- **L2TPv3** — able to encapsulate Ethernet etc.

---
layout: section
---

# TLS

---

# L7 secure tunnel: SSL / TLS

- Secure Sockets Layer (Netscape) / Transport Layer Security (IETF successor)
- Now an IETF standard (**RFC 2246**, TLS 1.0 — Jan '99; current: **TLS 1.3**, RFC 8446)
- Used by most L7 protocols (HTTPS, SMTPS, IMAPS, databases etc.) — but **not SSH**!
- Protocol for using one or two public/private keys (optionals):
  - to authenticate a server to a client
  - and by requiring a client key to authenticate the client to the server
- Establish a **shared symmetric key** (the session key)
- Provides **authentication, message integrity and confidentiality**
- Target of numerous attacks (downgrade, POODLE, CRIME, BEAST — see below)

---

# TLS architecture

- Used to protect communication in a **client-server** scenario
- TLS components:
  - **Record layer** — encrypts and authenticates data
  - **Handshake protocol** — chooses crypto blocks and authenticates peers
  - **Alert protocol** — protocol management (errors, closure)
  - **ChangeCipherSpec** — switch to the newly negotiated keys

<!-- all four are content types carried by the record layer -->

---

# TLS handshake — the conversation

<v-clicks>

- Hi, what crypto blocks can we use? *(ClientHello)*
- What about these crypto blocks? *(ServerHello)*
- Let's create a key for encryption using DH *(Server Key Exchange)*
- Btw here is my certificate *(ServerCertificate)*
- OK, if you want I can also authenticate using a certificate *(Client Auth)*
- All good, let's encrypt *(Server & Client)*

</v-clicks>

---

# TLS Record layer

- Used to **fragment** data if required
- **Compression is now deprecated** due to the **CRIME** attack (removed in TLS 1.3)
- Uses negotiated algorithms to encrypt and hash data

---
layout: two-cols
---

# TLS downgrade attack

- **TLS 1.3** introduces a **downgrade sentinel**: when a server that supports 1.3 falls back to 1.2/1.1, it sets the last 8 bytes of `ServerHello.random` to `DOWNGRD\x01` / `DOWNGRD\x00`
- The **client** checks this value — if it offered 1.3 and sees the sentinel, the handshake was tampered with
- It is covered by the **handshake transcript hash**, so it cannot be forged by a MITM
- The picture shows the classic **POODLE** variant: a MITM strips 1.2/1.1 from the ClientHello until the client falls back to SSL 3.0

[acunetix.com — TLS vulnerabilities (final part)](https://www.acunetix.com/blog/articles/tls-vulnerabilities-attacks-final-part/)

::right::

<div class="img-col">
<img src="./images/tls_downgrade_poodle_attack.png" />
<em>POODLE — MITM forces SSL 3.0 fallback</em>
</div>

---
layout: two-cols
---

# TLS CRIME attack

- **Compression Ratio Info-leak Made Easy**
- Compression algorithm replaces repeated byte sequences with a pointer to the first instance of that sequence (so the attacker adds **one character at a time**)
- Requires the attacker to inject its guess into the *same* compression context (e.g. a cookie + the request body)

[acunetix.com](https://www.acunetix.com/blog/articles/tls-vulnerabilities-attacks-final-part/)

::right::

<div class="img-col">
<img src="./images/tls_crime_attack_overview.png" class="img-sm" />
<img src="./images/tls_crime_attack_cookie_probing.png" class="img-sm" />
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
<img src="./images/tunnel_port_forwarding_icon.png" />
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
layout: two-cols
---

# Chisel

**TCP/UDP tunnel, transported over HTTP, secured via SSH** :)

- Useful when only HTTP(S) egress is allowed (proxies, captive portals)

[github.com/jpillora/chisel](https://github.com/jpillora/chisel)
[ssh.com — SSH tunneling example](https://www.ssh.com/academy/ssh/tunneling-example)

::right::

<div class="img-col">
<img src="./images/chisel_architecture.png" />
</div>

---
layout: section
---

# Modern VPNs

---

# OpenVPN

- Easy to set up!
- A userspace process over **UDP/TCP 1194**, not tied to the OS kernel
- Uses **TLS** (OpenSSL) for its **control channel**; data packets use OpenVPN's own framing with the negotiated cipher
- Authentication: pre-shared keys / user & password / certificates
- Server/admin generates embedded **.ovpn file** containing client key + certificate, client imports it!
- Mobile OS support (iOS + Android apps)
- May tunnel **L3 packets** (`tun`) or **L2 frames** (`tap` / bridge)!

---

# WireGuard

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

---

# Recap — tunnels vs transport

- "Layer 2 VPN" describes the **payload**, not what it rides on

| Protocol | Tunnels (payload) | Rides on | Crypto / keying |
| -------- | ----------------- | -------- | --------------- |
| **L2TP** | L2 frames (PPP; Ethernet in v3) | UDP 1701 | none — pair with IPsec |
| **IPsec — tunnel** | whole IP packet (L3) | IP proto **50** (ESP) / **51** (AH), + UDP 4500 with NAT-T | IKEv2 |
| **IPsec — transport** | L4 segment (IP header kept) | IP proto 50 / 51 | IKEv2 |
| **WireGuard** | whole IP packet (L3) | UDP | Noise\_IK: X25519, ChaCha20-Poly1305, BLAKE2s |
| **OpenVPN** | L3 (`tun`) or L2 (`tap`) | UDP / TCP 1194 | TLS control channel + symmetric data channel |
| **TLS** | L7 application stream | TCP (DTLS: UDP) | TLS handshake, X.509 |
| **SSH** | L7 (shell, SFTP) + L4 (port forwarding, SOCKS) | TCP 22 | SSH KEX (ECDH) + host keys |

---

# Cloud-based tunnel services

- **Commercial VPNs** (NordVPN, ProtonVPN, ExpressVPN etc.)
  - privacy / bypassing geo-blocking
- **Cloud interconnection** for business networks
  - Connect servers in hybrid clouds
  - Google Cloud VPN, AWS VPN, Cloudflare Tunnel etc.
- **Ingress tunnels** (i.e., port forwarding)
  - Bypass NAT restrictions / hide IP / add firewall
  - Reverse SSH, Cloudflare Tunnel, ngrok, Pinggy.io etc.

---
layout: two-cols
---

# Example: Cloudflare

[Cloudflare One — connect networks](https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/)

::right::

<div class="img-col">
<img src="./images/cloudflare_tunnel_flow.png" />
</div>

---
layout: end
class: text-center
---

# Thank you

**Further reading:**
*Computer Security and the Internet: Tools and Jewels* — Paul C. van Oorschot (Springer, 2021)

[people.scs.carleton.ca/~paulv/toolsjewels.html](https://people.scs.carleton.ca/~paulv/toolsjewels.html)
