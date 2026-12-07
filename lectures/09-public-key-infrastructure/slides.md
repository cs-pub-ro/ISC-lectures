---
routerMode: hash
download: 'slides.pdf'
theme: ../../isc-theme
colorSchema: light
selectable: false
touying:
  preset: isc
title: Lecture 9 — Public Key Infrastructure
info: |
  ## ISC — Lecture 9 · Public Key Infrastructure
  [ocw.cs.pub.ro/courses/isc](https://ocw.cs.pub.ro/courses/isc)
transition: slide-left
src: ../_shared/intro.md#1
---
---
layout: cover
title: "Lecture 9: Public Key Infrastructure"
subtitle: "Trust anchors, certificates, and how the web proves who it is"
---

::default::

<!--
Welcome students; today we look at how public keys are distributed and trusted at scale.
-->

---

# Contents

<v-clicks>

1. Public-key distribution problem
2. Certificates
3. Validation types
4. Case studies
5. TOFU
6. E2EE messengers
7. Email security, DNS-based PKI

</v-clicks>

---
layout: section
---

# The problem

---
layout: two-cols
---

# Public-key distribution problem

- Digital signatures (also: public-key encryption)

<v-clicks>

- Public key must be given to **all interested parties**
- **How?** MitM may alter public keys during transport → **integrity** guarantees!
- Transfer it over a secure channel?
- Use one (or many) **common trusted parties**?
- **Public announcement** / TOFU (YOLO)

</v-clicks>

::right::

<div style="padding: 2em;">

```
signature = Sign(message, privA)
valid = Verify(signature, pubA)
```

</div>

---

# Solutions

**Public Key Infrastructure:**

- A central authority that manages trust
- Trust is **built-in** (installed together with the OS)
- Requires a mechanism for verifying trust by the central authority

**Web of Trust (PGP):**

- Relies on **peer-to-peer** (decentralized) trust transfer
- Requires a mechanism for 'manual' key transfer
- Based on the **transitive** relationship of trust

---

# Public Key Infrastructure

- 1st Idea: Store public keys in **public trusted repositories**?
  - Operated by trusted **authorities**!
  - Must do: **PK owner verification** - costs / inconvenience?
- **Trusted channel** with authority, database integrity? <br>
  => **Digital signature** of each 'public key entry' with the authority's key!
- Multi-level hierarchies?
  - Don't put all eggs in the same basket!
  - Intermediate authorities signed by higher-level authorities
  - Turtles all the way down → **trust anchor**

---
layout: section
---

# X.509 & Formats

---
layout: two-cols
---

# Certificates

- Proof you **have/did** something of some relevance
- Attributes:
  - Your identity
  - What does it prove
  - The issuing authority
  - Entitlements
  - Expiration date
  - ID / Registration number
  - Custom metadata etc.
- **Standard for certificates: X.509**

::right::

<div class="img-col">
<img src="./images/certificate_of_participation_example.png" />
</div>

---
layout: two-cols
---

# X.500 standards

- **X.500** — ITU specifications for Directory Services (like LDAP)
- Identifying an entity: **DN** (Distinguished Name)
- DN fields:
  - C: Country
  - O: Organization
  - OU: Organizational Unit
  - DC: Domain Component
  - etc!

::right::

<div style="padding: 2em;">

```
dn: cn=John Doe, dc=example, dc=com
cn: John Doe
givenName: John
sn: Doe
telephoneNumber: +1 123 456 789
mail: john@example.com
```

</div>

---
layout: two-cols
class: cols-60-40
---

# Certificate structure: X.509

- Standard for information fields:
  - Version (v3) / serial number
  - **Validity period**
  - Subject / Alt. Names
  - Issuer
  - **Key usages**
  - Signature algorithm
  - Digital signature (commonly displayed as fingerprint)
  - Extensions …

::right::

<div class="img-col">
<img src="./images/x509_certificate_structure.png" />
</div>

---
layout: two-cols
---

# Encodings vs standards

- **X.509** standard, but many possible encodings!
- **ASN.1** — Abstract Syntax Notation One (X.690)
  - Basic/Canonical/Distinguished Encoding Rules
  - **DER** — "there is one and only one way to encode a message"
- File formats (most ASN.1-based):
  - **PEM** (base64), SSH, ASCII Armor (GPG), p10/p8/p7 (PKCS/DER) etc.
- Other certificate standards:
  - SPKI (Simple PKI)
  - RFC 2440 (OpenPGP Message Format)
  - Card Verifiable Certificates — embedded devices

::right::

<div class="img-col">
<img style="width: 15em;" src="./images/asn1_der_sequence_encoding.png" />
</div>

---
layout: two-cols
class: cols-40-60
---

# ASN.1/BER, practically

<div style="padding: 1em;">

- Everything is **TLV**: `tag | length | value` — here `02` is the INTEGER tag
- Length: short form up to 127, then long form `81 xx`, `82 xx xx` …
- Minimal two's complement for integers — that is what makes **DER** unique

</div>

::right::

<div style="padding: 1em;">

| Integer value | BER encoding   |
| ------------- | -------------- |
| 0             | `02 01 00`     |
| 127           | `02 01 7F`     |
| 256           | `02 02 01 00`  |
| -129          | `02 02 FF 7F`  |


| Type     | Content  | Encoding                  |
| -------- | -------- | ------------------------- |
| BOOLEAN  | `TRUE`   | `01 01 FF`                |
| OID      | 2.5.29.15 | `06 03 55 1D 0F`         |
| NULL     | —        | `05 00`                   |
| SEQUENCE | `{0, 1}` | `30 06 02 01 00 02 01 01` |

<!--
Tag-length-value: 02 = INTEGER tag; length, then bytes.
2.5.29.15 = keyUsage; the first OID octet is 40*2 + 5 = 0x55.
-->
</div>

<style>
table { font-size: 0.8em; }
</style>

---
layout: section
---

# The PKI

---

# Obtaining certificates

<v-clicks>

1. Applicant generates **PK + certificate signing request (CSR)**
   - Public key + identification (CN, OU etc.), purpose & other fields
   - **PKCS #10** standard 🙃
2. Submits CSR to **Certification Authority**
   - E.g., governmental office / mail / web / automated protocols
3. CA **verifies** the identity, **signs** & emits the certificate
4. Gives the digital file back to the applicant (via untrusted channels)
5. Start using the certificate!
   - e.g., configure a TLS server

</v-clicks>

---
layout: two-cols
class: cols-65-35
---

# Certificate Authorities

- Commercial / Non-Profit organizations implementing **rigorous validation standards**
- Must **secure** their data (signing private keys)
- Must maintain **public trust**
- Must **NOT** sign off fraudulent identities!
- Hierarchical verification:
  - Leaf Cert → Intermediate CAs (may have restrictions, e.g., Extended Key Usage) → trusted by ultimate **Root CAs**
- Trust the gatekeepers?
  - **Mutual assurance:** popular OS & browser vendors!
  - + **Certificate Transparency**

::right::

<div class="img-col" style="margin-top: 2em;">
<img src="./images/ca_hierarchy_root_intermediate_leaf.png" />
</div>

---

# Self-signed CAs

<v-clicks>

1. Create a **private key** for the CA (`ca.key` — keep it offline!)
2. Create the **CA certificate** — self-signed, with `basicConstraints: CA:TRUE`
3. Add the CA certificate to the **trust store of every client**:
   - Debian/Ubuntu: `sudo cp ca.crt /usr/local/share/ca-certificates/` + `sudo update-ca-certificates`
   - Fedora: `update-ca-trust`; macOS: Keychain; **Firefox keeps its own (NSS) store**
4. Create a **key + CSR** for the webserver — the hostname goes in **SAN** (CN is ignored!)
5. **Sign** the CSR with the CA key → leaf certificate
6. **Deploy** leaf + chain, then test: `openssl s_client -CAfile ca.crt -connect host:443`
7. ?? → Profit!

</v-clicks>

<!--
Home-lab classic: your own root of trust.
Two classic failures: copying the file without update-ca-certificates (nothing is trusted),
and putting the hostname only in CN (browsers stopped looking at CN years ago).
-->

---
layout: two-cols
---

# Certificate revocation

- Server is **compromised**, private key stolen
- Certificate valid until expiration date?
- CAs have another role: **revocation**
- CAs can **also** be revoked 😈
- **Certificate Revocation Lists (CRLs)**
- **Online Certificate Status Protocol (OCSP)**

::right::

<div class="img-col">
<img src="./images/crl_viewer_revoked_certificates.png" />
</div>

---

# Certificate Revocation Lists (CRLs)

- CRL = a signed list of revoked certificate serial numbers
  (obtained from URL)
- Can be accessed via **HTTPS, LDAP, FTP**
- CRLs must be **signed by the CA** too (or using a delegated key)
- Someone (browsers) need to **verify** the list
- What happens if the list is **not available**? (DoS on the browser)
- Reasons to revoke, hold, or unlist a certificate (RFC 5280):
  - `unspecified (0)`
  - `keyCompromise (1)`
  - `cACompromise (2)`
  - `privilegeWithdrawn (9)`

---
layout: two-cols
---

# Online Certificate Status Protocol (OCSP)

- Protocol used to **replace the (simple, but heavy) CRLs**
- Requests are made **per certificate**, not the full list
- Client–Server protocol
- The server is specified **in the certificate** to be checked
- OCSP uses **ASN.1** format over HTTP
- **OCSP stapling:**
  - Privacy + availability mechanism for the server to send the certificate status **directly** with the certificate

::right::

<div style="padding: 2em;">

```text
CertID ::= SEQUENCE {
  hashAlgorithm    AlgorithmIdentifier,
  issuerNameHash   OCTET STRING,
  issuerKeyHash    OCTET STRING,
  serialNumber     CertificateSerialNumber
}
```

<div class="img-col">
<img src="./images/certificate_aia_ocsp_urls.png" />
</div>
</div>

---
layout: two-cols
class: cols-65-35
---

# Certificate usage & validation

- **Server vs Client/User** (e.g., VPN authentication)
- **Key Usage** / constraints:
  - digital signatures, non-repudiation, CA (cert-signing), CRL sign, encryption etc.
- **Validation level:**
  - **Domain Validation**
  - **Organization Validation** - vet legal entity
  - **Extended Validation** - strictest checks
- **EV is now invisible:** Chrome 77 / FF 70 (2019) dropped the green bar

::right::

<div class="img-col">
<img src="./images/ev_certificate_browser_popup.png" />
</div>

---

# Certificate Authority types

- **Government CAs** (e.g., EU Digital Identity)
- **Commercial CAs**
  - GlobalSign, IdenTrust, Comodo -> Sectigo, Verisign -> DigiCert etc.
- OS/Browser Root CA lists: **> 100** trusted authorities!
- **Open-Source CAs:**
  - **Let's Encrypt: > 50% market share!**
  - Only Domain Validation — fully automated!
- New players? **Cross-Signing!**
  - Let's Encrypt was signed by IdenTrust for backwards compatibility!

---

# Let's Encrypt: ACME protocol

- **Automatic Certificate Management Environment** by ISRG
- Automate CSR generation & validation:
  - CA challenges client with a **random token** (_nonce_-like)
  - Certificate client publishes that token on server (**HTTP**) or **DNS TXT**
record
  - CA queries server/DNS to check for that nonce
- Tools / libraries:
  - [certbot](https://letsencrypt.org/docs/client-options/)

---
layout: two-cols
class: cols-65-35
---

# Certificate pinning

- Problem: **any** of the >100 root CAs may issue a cert. for any domain
  - one rogue CA → TLS is broken **globally**
- Pinning: the client stores the **expected key/cert**
  - SPKI - Subject Public Key Info (DER-encoded: public key + algorithm)
  - pin the **SPKI hash**, not the certificate (renewal/reissue)
- Where it lives: a **private trust store**
- Cost: rotation needs a **client update** -> always have **backup pin**
- Browser attempt: **HPKP** (HTTP `Public-Key-Pins:`) -- 
  trivially self-DoS; hostile pin locks the owner out, removed in 2019!
- Replaced with: **short-lived certificates + CT + CAA**

::right::

<div class="img-col">

```mermaid {theme: 'isc-cartoon', scale: 0.7}
flowchart TD
  C["Client"] -->|"TLS handshake"| S["Server<br/><em>certificate chain</em>"]
  S --> V{"SPKI hash<br/>= pinned?"}
  V -->|"yes"| OK["continue"]
  V -->|"no"| FAIL["abort<br/><em>no CA can help</em>"]
```

</div>

---

# Compromised CAs

- **Supply chain attack:** attack CAs / steal private keys & forge certificates
- Or: **untrustworthy CAs** in browser databases (e.g., state controlled)
- Incidents:
  - **Thawte (2008)** — validation: register sslcertificates@live.com and obtain a rogue SSL certificate for Microsoft's live.com!
  - **DigiNotar (2011)** — hacked, MitM for Iranian users, bankrupt
  - **TurkTrust (2011)** — accidentally issues two intermediate CA certificates to subscribers
  - **MCS Holdings (2015, China)** — issued certificates for Google domains
  - **Symantec (2015‑2017)**, ~30k misissued certs => eventual distrust
  - **eMudhra (2026)**: used very small private keys (4, 56, 66, 115, 155...) :x 

---

# Certificate Transparency

- Who watches the watchers?
- CA compromised … how to detect **foul play**?
- Publish all issued certificates on an **append-only public log** (Merkle tree)!
- How?
  - CSR → **PreCertificate** → send to logs → **Signed Certificate Timestamp**
  - **SCT** — promise the certificate will be appended within a time window → send back to CA → finally obtain a valid certificate (with SCT embedded within)!
- **Browsers require proof of SCT:** Chrome / Safari

---
layout: section
---

# Beyond web certs

---

# Alt. public key validation approaches

- Problem: domain validation not applicable
- **Email** (on same domain, e.g. gmail.com)
- **Instant messaging** (user chat confidentiality)
- **Self-signed certificates**
- Out of band / manual **fingerprint validation**
- **Trust on First Use (TOFU)**
- **Decentralized / Web of Trust!**

---
layout: two-cols
---

# TOFU

- **Trust on First Use** / Leap of Faith
- SSH: *do you accept this key?*
- Key remains cached (`~/.ssh/known_hosts`)
- Compare **fingerprints**

::right::

<div class="img-col">
<img src="./images/ssh_host_key_changed_warning.png" />
</div>

---
layout: two-cols
---

# E2EE messengers

- Chat applications → **untrusted server**
  - E.g., Zucc / NSA / Russian gov.
- Server must not read **or** MITM the chat → **end-to-end encryption**
- **TOFU + fingerprint checking**
- **QR codes / safety numbers FTW!**
- Example applications:
  - **OTR** (2004, XMPP) — the pioneer (TBD in lecture 11)
  - **Signal / WhatsApp** — Signal Protocol (X3DH + Double Ratchet)
  - XMPP (Jabber) clients

::right::

<div class="img-col">
<img src="./images/signal_safety_number_verification.png" />
</div>

---
layout: two-cols
---

# GPG/PGP — Web of Trust model

- Decentralized, ad-hoc management of keys
- Does **not** use X.509 → lightweight certificates
- **Friends endorse** a person
- Key signing parties / conferences etc.
- Distributed via **key servers**
- **Trust scoring:**
  - Must be signed by **fully-trusted** or at least **3 marginally trusted** keys
  - Trust doesn't propagate when path length **> 5**

::right::

<div class="img-col">
<img src="./images/web_of_trust_graph.png" />
</div>

---

# Secure email

- Client → Mail Server: **STARTTLS / IMAPS / SMTPS**
- P2P / End-to-end encryption?
  - **PGP/GPG**, **S/MIME** (Secure/Multipurpose Internet Mail Extensions)
- Public key usually sent as attachment (TOFU?)
- Problems: key provisioning, webmail …
- Outlook, Gmail, and Apple Mail may support **S/MIME**
- Thunderbird has built-in for S/MIME & GPG
- Browser-based mail: extensions (WebPG)
- Provider-based encryption: **ProtonMail**

---
layout: two-cols
---

# Email server authentication

- Prevent **mail spoofing** & spam
- **DKIM & SPF:** both use DNS records
- **DomainKeys Identified Mail:**
  - Public-key signature of emails originating from the server
- **Sender Policy Framework:**
  - IP addresses allowed to send using the SMTP server
  - E.g., allow marketing services (e.g., sendgrid / mailgun) to send mails using the company's domains

::right::

<div class="img-col">
<img src="./images/dkim_signing_verification_flow.png" />
</div>

---
layout: two-cols
---

# DNSSEC

- DNS cache easily **poisoned**!
- Domain Name System **Security Extensions**:
  - Domain has priv/pub key (**DNSKEY** record) and signs all records
  - Parent zone authenticates your public key (and so on, recursively)
  - Root DNS zones' keys are trusted by resolvers (similar to Root CAs in browsers)
  - Actually, the recursive resolve process is a bit more complicated than this :X

::right::

<div class="img-col">
<img src="./images/dnssec_validation_chain.png" />
</div>

---
layout: two-cols
class: cols-60-40
---

# Who may issue: CAA records

- DNS Certification Authority Authorization (**CAA**, RFC 8659): DNS record listing the CAs **allowed to issue** for a domain
  - `exam.ro. CAA 0 issue "letsencrypt.org"`
- **No CAA record = any CA may issue** - the default, and the usual case!
- CAs **must check CAA before signing** (CA/Browser Forum baseline requirements)
- Usable **today**, no DNSSEC needed, but as strong as the CA honoring it
- Cheap defense in depth (fewer CAs that can be tricked into misissuing for you)

::right::

<div class="img-col" style="padding: 3em;">

```mermaid {theme: 'isc-cartoon', scale: 0.6}
sequenceDiagram
  participant A as ACME client
  participant CA as CA
  participant D as DNS
  A->>CA: CSR for example.com
  CA->>D: CAA lookup (issue)
  D->>CA: letsencrypt.org
  CA->>CA: match → sign, else refuse
  CA->>A: certificate
```

</div>

---
layout: two-cols
class: cols-55-45
---

# DANE — put the certificate in DNS

- Idea: publish the **expected certificate** in DNS, so no CA is needed
- **TLSA** record (RFC 6698 using `_port._protocol.` subdomain):
  `_443._tcp.www.example.com.  TLSA 3 1 1 <hex SHA-256(SPKI)>`
- **Requires DNSSEC** - without it the attacker just rewrites the TLSA record
- DANE-EE (cert usage 3) -> **self-signed certificates become safe**, no CA can impersonate you
- Deployed in **SMTP** (MTA-to-MTA, Postfix/Exim), XMPP, SIP - but **browsers never implemented it**

::right::

<div class="img-col">

```mermaid {theme: 'isc-cartoon', scale: 0.8}
flowchart TD
  C["Client"] -->|"1. TLSA query"| D["DNS<br/><em>DNSSEC chain</em>"]
  D -->|"SPKI hash"| C
  C -->|"2. TLS: compare"| S["Server<br/><em>self-signed is fine</em>"]
```

</div>

---
layout: two-cols
class: cols-55-45
---

# RPKI - PKI for the routing table

- Same X.509 machinery, different asset: **IP prefixes** instead of hostnames (remember lecture 8?)
- Hierarchy: **IANA -> RIR** (RIPE, ARIN, APNIC...) **-> local registry / ISP** -> *delegated* resource certificates
- The prefix holder publishes a **ROA** (Route Origin Authorization):
- Relying parties validate -> routers fetch the result over **RTR** (RFC 8210) -> **ROV**
  - `Valid` / `Invalid` (drop it) / `NotFound` (default => accept!)
- Limits: protects the **origin only**, not the AS path (**BGPsec** for that)

::right::

<div class="img-col">

```mermaid {theme: 'isc-cartoon', scale: 0.6}
flowchart TD
  IANA --> RIR["RIR<br/><em>trust anchor</em>"]
  RIR --> ISP["LIR / ISP"]
  ISP --> ROA["ROA<br/><em>prefix + AS</em>"]
  ROA --> V["Validator<br/><em>VRPs</em>"]
  V -->|"RTR"| R["Router<br/><em>ROV</em>"]
```

</div>

---
layout: end
class: text-center
---

# Thank you

**Further reading:**
*Computer Security and the Internet: Tools and Jewels* — Paul C. van Oorschot (Springer, 2021)

[people.scs.carleton.ca/~paulv/toolsjewels.html](https://people.scs.carleton.ca/~paulv/toolsjewels.html)
