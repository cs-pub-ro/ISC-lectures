FROM python:3.12-slim

ENV PYTHONUNBUFFERED=1

WORKDIR /srv

COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

COPY app.py schema.sql ./
COPY templates/ ./templates/

EXPOSE 8000

CMD ["python", "app.py"]
