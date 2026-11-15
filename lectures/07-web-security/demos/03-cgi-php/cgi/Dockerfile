FROM debian:13

ENV DEBIAN_FRONTEND=noninteractive
RUN apt-get update && apt-get -y install python3

WORKDIR /srv

COPY cgi-bin/ /srv/cgi-bin/
COPY index.html /srv/index.html

RUN chmod +x /srv/cgi-bin/*.py /srv/cgi-bin/*.sh

EXPOSE 8000

CMD ["python3", "-m", "http.server", "--cgi", "8000"]
