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

# Network attacks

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
  - Must be lower than **2%** in a properly-built implementation

<!--
Physically tapping a line: cheap tools, detectable via light loss.
-->

::right::

<div class="img-col">
<img src="./images/fiber_tap_diagram.jpg" class="img-sm" />
<img src="./images/fiber_tap_device.jpg" class="img-sm" />
</div>

---
layout: section
---

# L2 security

---

# L2 attacks

<v-clicks>

- **MAC Spoofing**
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
- Device's OS receives two ARP packets — who to trust, first / last?
- **Fix:** static ARP entries …
- **Better:** detection and alerting!

<!--
Emphasize: ARP has no authentication; the real fix is detection, not just static entries.
-->

::right::

<div class="img-col">
<img src="./images/arp_spoofing_attack.jpg" />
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
<img src="./images/vlan_hopping_double_tag.jpg" class="img-sm" />
<img src="./images/ethernet_8021q_frame.jpg" class="img-sm" />
</div>

---
layout: two-cols
---

# Wardriving

- Driving around & cracking Wi-Fi networks
- Tools: **aircrack-ng** + supported drivers :(
- + portable devices (rooted mobile phones, embedded SBCs, etc.)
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

</v-clicks>

<!--
These counter the specific L2 attacks just listed.
-->

---
layout: two-cols
---

# 802.1x

- Network devices enforcing different security policies

<!--
Port-based network access control; pairs with WPA Enterprise for wireless.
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
- **Source Routing** (SSRR / LSSR headers)
  - Sender can specify the path the packet should take through the network
- **Routing protocol spoofing**
  - Yet another MITM 🤖
- **[Distributed] Denial of Service!**

</v-clicks>

---
layout: two-cols
---

# DHCP spoofing

- DHCP uses **broadcast** (multicast for DHCPv6) over local network
- **Any server can declare itself authoritative!**
- Attacker makes itself **default gateway + DNS**
- **Bonus:** block responses from the legitimate DHCP server
  - Spoof its MAC address → the switch forwards its replies to the attacker
- **CVE-2018-5732** (OpenBSD / FreeBSD `dhcpd`)
  - Failure to properly bounds-check a buffer for DHCP options allows a malicious server to cause a buffer overflow …

<!--
Show how a rogue DHCP becomes the gateway/DNS: trivially a network MITM.
-->

::right::

<div class="img-col">
<img src="./images/dhcp_dora_sequence.jpg" />
</div>

---

# Routing protocol attacks

- **OSPF spoofing** …
  - [draft-ietf-rpsec-ospf-vuln](https://datatracker.ietf.org/doc/html/draft-ietf-rpsec-ospf-vuln-02)
- Mitigations:
  - **TTL Security Check** (value should be 255)
  - Add authentication for messages (preferably different for each router-link)
  - **HMAC-SHA-256** message authentication (RFC 5709)
- **BGP spoofing** …
  - (Sub)Prefix Hijacking
  - "China Telecom has been using poisoned internet routes to suck up massive amounts of US and Canadian internet traffic" — 2018 [4]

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

- Ping sweep / Port scanning
- **TCP sequence number prediction**
  - Inject counterfeit packets into stream
- Encrypted protocols? **Replay attacks!**
- Does **NAT** help with security?
  - Nope … But most NAT SOHO (small-office/home) devices have stateful firewalls enabled!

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
- Cannot be **blocked**, only **sinked!**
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
- Sends lots of requests to server
- Server replies **larger packets** to the spoofed victim
- Victim overflows with traffic
- Classic targets: **DNS, NTP, SSDP, CLDAP**
- Even **TCP** works: **Memcached** misconfiguration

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

# Networking equipment manufacturers

- Huge market!
- Palo Alto
- Fortinet
- Cisco
- Juniper
- Check Point
- Forcepoint
- Sophos
- Huawei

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

| Reality \ Detection Result | True           | False          |
|----------------------------|----------------|----------------|
| **True**                   | True Positive  | False Negative |
| **False**                  | False Positive | True Negative  |

<!--
Frame IDS/IPS as classification: explain TP/FP/FN/TN trade-offs.
-->

---

# Networking equipment attacks

- How do you figure out if a router/firewall is compromised?
- **Cisco Security Advisories:** [4854 vulnerabilities](https://sec.cisco.com/security/advisories) (as of 14.04.2024)
  - **CVE-2023-20198:** Multiple Vulnerabilities in Cisco IOS XE Software Web UI Feature
  - **CVE-2023-20214:** Cisco SD-WAN vManage Unauthenticated REST API Access Vulnerability
- **Palo Alto:** CVE-2024-3400 PAN-OS — OS Command Injection in GlobalProtect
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
- DNS relies heavily on **caching** for efficiency, enabling **cache pollution** attacks
- **DNSSec:**
  - Each domain signs its zone with a private key
  - Public keys published via DNS
  - Zones signed by parent zones
  - Privacy: **TBD!**

[Source [3]](http://unixwiz.net/techtips/iguide-kaminsky-dns-vuln.html)

<!--
DNSData is integrity/availability, not privacy — it's still TBD.
-->

---

# SNMP security

- **Simple Network Management Protocol**
- Management Information Base = **MIB**
- Uses standard **OIDs** instead of names, e.g.:
  - `net.snmp.example.heartbeat.rate` → `1.3.6.1.4.1.8072.2.3.2.1`
- **SNMPv1** is simple, effective, and provides the majority of SNMP service in the field
- **SNMPv2** adds some functionality to v1
- **SNMPv3** adds authentication & privacy on top of v2c

<!--
OIDs are dotted-number paths; SNMPv3 adds auth/privacy, v2c stays the most deployed.
-->

---

# Email security

- **SPF** — which IPs may send the domain's mail

```text
example.com.  IN  TXT  "v=spf1 mx ip4:203.1.2.123 -all"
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

<!--
Honeypots are cheap intelligence: study attacks on a sacrificial system.
-->

::right::

<div class="img-col">
<img src="./images/honeypot_architecture.jpg" />
</div>

---

# References

- [1] [https://www.cs.purdue.edu/homes/dec/essay.network.layers.html](https://www.cs.purdue.edu/homes/dec/essay.network.layers.html)
- [2] [https://www.cs.columbia.edu/~smb/papers/ipext.pdf](https://www.cs.columbia.edu/~smb/papers/ipext.pdf)
- [3] [http://unixwiz.net/techtips/iguide-kaminsky-dns-vuln.html](http://unixwiz.net/techtips/iguide-kaminsky-dns-vuln.html)
- [4] [https://boingboing.net/2018/10/26/bgp-pop-mitm.html](https://boingboing.net/2018/10/26/bgp-pop-mitm.html)

---
layout: end
class: text-center
---

# Thank you

**Further reading:**
*Computer Security and the Internet: Tools and Jewels* — Paul C. van Oorschot (Springer, 2021)

[people.scs.carleton.ca/~paulv/toolsjewels.html](https://people.scs.carleton.ca/~paulv/toolsjewels.html)
