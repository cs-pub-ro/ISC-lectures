---
routerMode: hash
download: 'slides.pdf'
theme: ../../isc-theme
colorSchema: light
selectable: false
touying:
  preset: isc
title: Lecture 8 — Local Network Security
info: |
  ## ISC — Lecture 8 · Local Network Security
  [ocw.cs.pub.ro/courses/isc](https://ocw.cs.pub.ro/courses/isc)
transition: slide-left
src: ../_shared/intro.md#1
---
---
layout: cover
title: "Lecture 8: Local Network Security"
subtitle: "Attacks and defenses across the network layers"
---

::default::

<!--
Welcome students; frame this lecture around how attackers and defenders operate across the OSI layers within a local network.
-->

---
layout: section
---

# Network attacks

---

# Attack categories

<v-clicks>

- **Reconnaissance**
  - Ping sweep / Port Scan
  - Sniffing
- **Availability**
  - [Distributed] Denial of Service
  - Amplification / reflection
- **Unauthorized Access**
  - Traffic alteration (MITM - Man-in-the-Middle)
  - Authentication (password / protocol breakage)
  - Remote Code Execution

</v-clicks>

---
layout: two-cols
class: cols-65-35
---

# OSI model

<!--
Playful mapping from the Purdue essay.
-->

| Dwarf    | Layer        | Gist |
|----------|--------------|------|
| Sleepy   | Physical     | Physical connections are boring |
| Sneezy   | Link         | Watch packets to see the "sneezy" pattern |
| Happy    | Network      | Everyone's happy with the Internet Protocol |
| Doc      | Transport    | It takes a Ph.D. to get transport right |
| Dopey    | Session      | A "dopey" unnecessary layer for comic relief |
| Bashful  | Presentation | Too "bashful" to appear in public |
| Grumpy   | Application  | Programmers and users always complain |

[Source [1]](https://www.cs.purdue.edu/homes/dec/essay.network.layers.html)

::right::

<div class="img-col">
<img src="./images/snow_white_poster.jpg" />
</div>

<style>
table { font-size: 0.8em; }
</style>

---
layout: two-cols
---

# L1: wire / fiber tapping

- You can buy one of these for ~**$350**
- Detect an attack like this by **loss of light**
  - A good tap loses **<1%** — measurable, so it can be detected

<!--
Physically tapping a line: cheap tools, detectable via light loss.
-->

::right::

<div class="img-col">
<img src="./images/fiber_tap_diagram.jpg" style="max-height: 255px;" />
<img src="./images/fiber_tap_device.jpg" style="max-height: 130px;" />
</div>

---
layout: section
---

# L2 security

---

# L2 attacks

<v-clicks>

- **MAC Spoofing**
- **MAC flooding** (CAM table overflow)
- **MITM attacks from insiders**
- **ARP Spoofing**
- **STP injection**
- **VLAN hacking**
  - VLAN hopping, Cisco DTP emulation, etc.
- Not on the same network?
  - Hack into the CEO's smart coffee machine / TV via its cloud service ;)
- **yersinia** — framework for L2 attacks (linux)

</v-clicks>

<!--
Note the lateral move: if not on the same network, pivot via a cloud-connected device.
-->

---
layout: two-cols
---

# ARP poisoning

- **ARP is unauthenticated!**
- The OS accepts the **latest reply** and overwrites its cache
- **Fix:** static ARP entries are brittle and don't scale
- **Better:** detection, alerting and **Dynamic ARP Inspection**!

<!--
Emphasize: ARP has no authentication; the real fix is detection, not just static entries.
-->

::right::

<div class="img-col">
<img src="./images/arp_spoofing_attack.jpg" />
</div>

---
layout: two-cols
---

# MAC flooding

- A switch learns **MAC → port** in a **CAM table** of finite size
- **Attack:** flood frames with random **unseen source MACs** until the table fills
- Full table → the switch **fails open**: unknown unicast is **flooded on every port**
  - it behaves like a **hub** — the attacker sniffs everything
- **Defenses:** port security / **sticky MAC**, MAC-learning rate limits, 802.1X
  - some vendors **err-disable** the port instead of flooding

<!--
Tools: macof (dsniff), ettercap.
Distinction worth making aloud: MAC spoofing impersonates an existing entry, flooding just
exhausts the table so the switch stops switching. Ask: why does port security stop both?
-->

::right::

<div class="img-col">

```mermaid {theme: 'isc-cartoon', scale: 0.75}
flowchart TD
  H1["Host 1"] --> S["Switch<br/><em>CAM table full</em>"]
  H2["Host 2"] --> S
  S --> H3["Host 3"]
  S -->|"unknown unicast<br/>flooded"| A["Attacker<br/><em>sniffs all traffic</em>"]
```

</div>

---
layout: two-cols
class: cols-65-35
---

# STP injection

- STP (802.1D) elects the **root bridge**: lowest bridge ID (priority + MAC)
- **Attack:** a rogue switch sends BPDUs with a lower priority (e.g. `0`)
- It becomes the **root** → the whole network **re-converges**
- All traffic now **transits the attacker** → sniffing / MITM
- **Defenses:** **BPDU Guard** on edge ports, **Root Protection** on the real root

<!--
The rogue switch claims the root role with priority-0 BPDUs; STP reconverges and all traffic is routed through the attacker.
-->

::right::

<div class="img-col">

```mermaid {theme: 'isc-cartoon', scale: 0.7}
flowchart TD
  H1["Host 1"] --> S1["Switch 1<br/><em>demoted from root</em>"]
  S1 --> A["Rogue switch<br/><em>new root: BPDU priority 0</em>"]
  A --> S2["Switch 2"]
  S2 --> H2["Host 2"]
  S1 -.-|"old path, now blocked"| S2
```

</div>

---
layout: two-cols
---

# VLAN hopping

- Trick the switch into treating untagged traffic as a different VLAN
- E.g., via double-tagging or DTP (Cisco) emulation

::right::

<div class="img-col">
<img src="./images/vlan_hopping_double_tag.jpg" style="max-height: 240px;" />
<img src="./images/ethernet_8021q_frame.jpg" style="max-height: 150px;" />
</div>

---
layout: two-cols
---

# Wardriving

- Driving around & cracking Wi-Fi networks
- Tools: **aircrack-ng** + supported drivers :(
- Portable devices (rooted phones, embedded SBCs, etc.)
- [WiFi Pineapple](https://shop.hak5.org/products/wifi-pineapple)
- [DIY: pwnagotchi](https://pwnagotchi.ai/)
  - Raspberry Pi Zero-based, captures crackable WPA key material
  - With AI / auto-tuning capabilities

<!--
Modern wardriving is cheap and portable.
-->

::right::

<div class="img-col">
<img src="./images/pwnagotchi_photo.jpg" />
</div>

---

# L2 protection

<v-clicks>

- Static ARP entries + **DHCP binding**
- **Sticky MAC** / switch port security
- **BPDU Guard**
- Secure wireless passwords
- **802.1x** / WPA Enterprise
- **Dynamic ARP Inspection (DAI)** — validates ARP against the DHCP binding table

</v-clicks>

<!--
These counter the specific L2 attacks just listed.
-->

---
layout: two-cols
---

# 802.1x

- Port-based access control: **no EAP, no traffic**
- Three roles:
  - **Supplicant** — the client device
  - **Authenticator** — switch / access point
  - **Authentication server** — RADIUS (AAA)
- Authenticator relays **EAPoL** between client and RADIUS over a shared secret

<!--
Port-based network access control; pairs with WPA Enterprise for wireless.
Point at the three roles in the figure on the right.
-->

::right::

<div class="img-col">
<img src="./images/radius_eap_flow.png" />
</div>

---
layout: section
---

# L3 attacks

---

# L3 attacks

<v-clicks>

- **IP spoofing**
- **DHCP spoofing**
- **Source Routing** (**LSRR** / **SSRR** IPv4 options)
  - Sender can specify the path the packet should take through the network
  - Universally disabled on modern routers
- **Routing protocol spoofing**
  - Yet another MITM 🤖
- **IPv6 Router Advertisement / ICMP redirect spoofing**
- **[Distributed] Denial of Service!**

</v-clicks>

---
layout: two-cols
class: cols-65-35
---

# DHCP spoofing

- DHCP uses **broadcast** (multicast for DHCPv6) over local network
- **Any server can declare itself authoritative!**
- Attacker makes itself **default gateway + DNS**
- **Bonus:** block responses from the legitimate DHCP server
  - Spoof its MAC address → the switch forwards its replies to the attacker
- **CVE-2018-5732** (OpenBSD / FreeBSD `dhcpd`)
  - Failure to bounds-check a buffer for DHCP options lets a malicious server cause a buffer overflow

<!--
Show how a rogue DHCP becomes the gateway/DNS: trivially a network MITM.
-->

::right::

<div class="img-col" style="margin: 5em;">

```mermaid {theme: 'isc-cartoon', scale: 0.65}
sequenceDiagram
  participant C as Client
  participant A as Rogue server (attacker)
  C->>A: DHCPDISCOVER
  A->>C: DHCPOFFER: gw + DNS = attacker
  C->>A: DHCPREQUEST
  A->>C: DHCPACK
```

</div>

---
layout: two-cols
class: cols-65-35
---

# IPv6 RA / ICMP redirects

- IPv6 hosts self-configure via **SLAAC** — the **Router Advertisement** names the default gateway
- **RA spoofing:** a rogue RA makes the attacker the **default router** (and DNS, via RDNSS)
  - the IPv6 twin of DHCP spoofing — instant MITM
- **ICMP redirect:** "use this better next hop" → the attacker rewrites a host's route
  - ICMPv4 type 5 / ICMPv6 type 137
- **Defenses:** **RA Guard**, `accept_ra=0`, `accept_redirects=0` — **SEND** exists but is not deployed

<!--
Same trust problem as ARP/DHCP, one layer up: the host believes whoever answers.
ICMP redirects turn a host into a relay without touching any switch config.
Also: DHCPv6 Guard alongside RA Guard on access ports.
-->

::right::

<div class="img-col">

```mermaid {theme: 'isc-cartoon', scale: 0.85}
flowchart TD
  A["Attacker<br/><em>sends forged RA</em>"] -->|"I am the default router"| H["Host<br/><em>gateway = attacker</em>"]
  H -->|"all traffic"| A
```

</div>

---

# Routing protocol attacks

- **OSPF spoofing**
  - [draft-ietf-rpsec-ospf-vuln](https://datatracker.ietf.org/doc/html/draft-ietf-rpsec-ospf-vuln-02)
- Mitigations:
  - **TTL Security Check** (value should be 255)
  - **HMAC-SHA-256** message authentication (RFC 5709), per-link keys
- **BGP spoofing**
  - (Sub)Prefix Hijacking
  - "China Telecom used poisoned routes to vacuum up US/Canadian traffic" — 2018 [4]
- **RPKI** — the BGP defence that actually exists:
  - **ROAs** cryptographically bind a prefix to the AS allowed to originate it
  - Routers do **Route Origin Validation (ROV)** and drop invalid announcements

<!--
BGP prefix hijacking is a real-world, large-scale routing attack.
-->

---
layout: section
---

# L4: TCP/IP attacks

---

# L4: TCP/IP attacks

<v-clicks>

- **Port scanning** - most common reconnaissance step
- **TCP sequence number prediction**
  - Inject counterfeit packets into stream
- Encrypted protocols? **Replay attacks!**
- Does **NAT** help with security?
  - Nope … But most NAT SOHO (small-office/home) devices run a stateful firewall!

</v-clicks>

[Source [2]](https://www.cs.columbia.edu/~smb/papers/ipext.pdf)

---

# Port scanning

- **TCP:**
  - **Full TCP connect** (SYN–ACK–ACK) — easily detectable (OS records connection)
  - **Half-open SYN** — more stealthy, also used for flooding ;)
  - **Xmas** — set many TCP flags, check server response
- **Protection?**
  - `iptables` `recent` module — rate limits scans from same sender
  - Use **IDS/IPS** system!
  - **Port knocking**
    - Hide important ports (e.g., ssh) from prying eyes!

<!--
Explain stealthy scan variants and cheap defenses like port knocking.
-->

---
layout: two-cols
---

# (Distributed) Denial of Service

- Examples: **TCP SYN Flood**
- **Distributed:** via botnets
  - **Zombies:** malware-infected machines
  - **Mirai Botnet:** IoT/routers
- Cannot be **blocked** at the edge, only **absorbed / scrubbed**
- Cloud-based reverse proxies (e.g., **Cloudflare**)

<!--
Key idea: DDoS can't be blocked at the edge, only absorbed/sunk.
-->

::right::

<div class="img-col">
<img src="./images/ddos_architecture.jpg" />
</div>

---
layout: two-cols
---

# DDoS: reflection / amplification

- Attacker **spoofs source IP address**
- Sends lots of small requests to open servers
- Server replies **larger packets** to the spoofed victim
- Victim overflows with traffic
- Classic targets and their gain:
  - **DNS** ~50×, **NTP** 550×, **Memcached** up to ~51,000×
- Even **TCP** works - Memcached needed no authentication

<!--
Reflection turns a helper server into an attacker; amplification scales it.
-->

::right::

<div class="img-col">
<img src="./images/udp_reflection_amplification.jpg" />
</div>

---

# L3 protection? Firewalls!

<v-clicks>

- **Access control**
  - `netfilter/iptables`: match traffic … `-j ACCEPT|DROP`
- **Layer X Firewall:** understanding of OSI level X or lower protocols
- Must be **fast!**
- **Stateful** vs. **Stateless**
- **Whitelisting** vs. **Blacklisting**
- Next-gen firewalls: **Deep Packet Inspection**
- **Virtual Private Networks (VPN)**

</v-clicks>

<!--
Firewalls are the primary L3 control; contrast stateful vs. stateless.
-->

---
layout: two-cols
---

# Networking vendors

- Huge market!
- A handful of vendors dominate: **Cisco, Fortinet, Palo&nbsp;Alto, Juniper, Check&nbsp;Point**
- Others in the collage: Forcepoint, Sophos, Huawei, SonicWall, Barracuda, WatchGuard, …

<!--
Big vendors; note that size does not imply security (next slide).
-->

::right::

<div class="img-col">
<img src="./images/vendor_logos_collage.jpg" />
</div>

---

# Intrusion Detection/Prevention Systems

- Intrusion detection is a **classification problem**
- **Proprietary** vs. **Open Source** (Snort, Suricata, etc.)
- Based on **signatures**
  - How to be fast? algorithms, GPU / FPGA
- **IDS** (passive tap, alerts) vs. **IPS** (inline, drops)

| Reality \ Detection Result | True           | False          |
|----------------------------|----------------|----------------|
| **True**                   | True Positive  | False Negative |
| **False**                  | False Positive | True Negative  |

- **Signature-based** (known patterns) vs. **anomaly-based** (baseline + deviations)
  - Anomaly detection trades **false negatives** for more **false positives**

<!--
Frame IDS/IPS as classification: explain TP/FP/FN/TN trade-offs.
-->

---

# Networking equipment attacks

- How do you figure out if a router/firewall is compromised?
- **Cisco Security Advisories:** [4,800+ vulnerabilities](https://sec.cisco.com/security/advisories) (as of Apr 2024)
  - **CVE-2023-20198:** Multiple Vulnerabilities in Cisco IOS XE Software Web UI Feature
  - **CVE-2023-20214:** Cisco SD-WAN vManage Unauthenticated REST API Access Vulnerability
- **Palo&nbsp;Alto:** CVE-2024-3400 PAN-OS — OS Command Injection in GlobalProtect
- **Fortinet:** CVE-2023-42790 — FortiOS & FortiProxy — Out-of-bounds Write in captive portal

<!--
Point out: even top vendors ship serious, real vulnerabilities.
-->

---
layout: section
---

# Service & protocol security

---

# DNS security

- DNS requests and responses are **not authenticated**
- DNS relies heavily on **caching** for efficiency — so **cache poisoning** is the classic attack
  - **Kaminsky (2008):** brute-force the transaction ID + source port before the real reply arrives
- **DNSSEC:**
  - Each domain signs its zone with a private key
  - Public keys published via DNS
  - Zones signed by parent zones
  - Data **integrity + authenticity** — **not** confidentiality
- **Privacy** comes from the transport, not DNSSEC: **DoH / DoT**

[Source [3]](https://unixwiz.net/techtips/iguide-kaminsky-dns-vuln.html)

<!--
DNSSEC is integrity/availability, not privacy; DoH/DoT cover transport privacy.
-->

---
layout: two-cols
---

# DNS zone transfer (AXFR)

- A **zone file** is the authoritative data of a domain — every record, TTL and internal name
- Slaves replicate it with **AXFR** over **TCP/53** — with **no authentication**
- Unrestricted `allow-transfer` → the **whole namespace** leaks
  - subdomains, internal IPs, mail servers, SPF/DKIM/DMARC
- **Fixes:** restrict `allow-transfer`, **TSIG**-signed transfers, **IXFR + NOTIFY**

<!--
AXFR is a legitimate replication mechanism, abused as reconnaissance.
Ask what an attacker gains from the full zone vs. guessing names (DNS brute force).
-->

::right::

<div style="margin-top: 3em; padding: 2em; font-size: 0.9em;">

```text
$ dig AXFR upb.ro @pub2.pub.ro
upb.ro. 8640 IN SOA pub.pub.ro. ...
upb.ro. 8640 IN NS  pub.pub.ro.
upb.ro. 8640 IN A   141.85.228.17
upb.ro. 3600 IN MX  0 ironport.upb.ro.
abc1.upb.ro. 8640 IN A 172.17.16.101
abc2.upb.ro. 8640 IN A 172.17.16.102
```

</div>

---

# SNMP security

- **Simple Network Management Protocol**
- Management Information Base = **MIB**
- Objects are addressed by **numeric OIDs**, with **symbolic names** from the MIB, e.g.:
  - `NET-SNMP-MIB::nsCacheTimeout` → `1.3.6.1.4.1.8072.1.3.2.1.2.1`
  - `1.3.6.1.4.1.8072` is Net-SNMP's private enterprise arc
- **SNMPv1** — plaintext **community string** (`public`/`private`), no per-user auth
- **SNMPv2c** — adds bulk retrieval and counters, still plaintext
- **SNMPv3** — adds **USM** authentication + privacy (encryption) on top of v2c
- Traffic is **UDP/161** (queries) and **UDP/162** (traps)

<!--
OIDs are dotted-number paths; symbolic names come from MIBs.
SNMPv1/v2c send the community string in the clear — a classic info leak.
-->

---

# Email security

- **SPF** — which IPs may send the domain's mail

```text
example.com.  IN  TXT  "v=spf1 ip4:203.0.113.25 -all"
```

- **DKIM** — cryptographic signature of the message

```text
sel._domainkey.example.com.  IN  TXT  "v=DKIM1; k=rsa; p=MIGfX8c13..."
```

- **DMARC** — policy when SPF/DKIM fail, + reporting

```text
_dmarc.example.com.  IN  TXT  "v=DMARC1; p=quarantine; rua=mailto:dmarc@example.com"
```

---
layout: two-cols
---

# Honeypots

- Easy-to-hack environment (hopefully) administered by security personnel
- Used to learn about hackers' behavior, new threats, and/or as decoy
- **Low interaction** (emulated — may be detected) vs. **High interaction** (real OS/apps)
- Virtual Machines as honeypots
- **Shadow honeypot** (right): an IDS/ADS diverts suspicious traffic to a sacrificial instance

<!--
Honeypots are cheap intelligence: study attacks on a sacrificial system.
-->

::right::

<div class="img-col">
<img src="./images/honeypot_architecture.jpg" />
</div>

---

# References

- [1] D. E. Comer, *The OSI Model: The Seven Layers* (Purdue essay) — [cs.purdue.edu](https://www.cs.purdue.edu/homes/dec/essay.network.layers.html)
- [2] S. Bellovin, *Security Problems in the IP Protocol Suite*, Columbia — [cs.columbia.edu](https://www.cs.columbia.edu/~smb/papers/ipext.pdf)
- [3] S. Friedl, *An Illustrated Guide to the Kaminsky DNS Vulnerability* — [unixwiz.net](https://unixwiz.net/techtips/iguide-kaminsky-dns-vuln.html)
- [4] C. Doctorow, *BGP hijacking MITM* (Boing Boing, 2018) — [boingboing.net](https://boingboing.net/2018/10/26/bgp-pop-mitm.html)

---
layout: end
class: text-center
---

# Thank you

**Further reading:**
*Computer Security and the Internet: Tools and Jewels* — Paul C. van Oorschot (Springer, 2021)

[people.scs.carleton.ca/~paulv/toolsjewels.html](https://people.scs.carleton.ca/~paulv/toolsjewels.html)
