FROM alpine:3.20

RUN apk add --no-cache curl
COPY run_demo.sh /run_demo.sh
RUN chmod +x /run_demo.sh

CMD ["/run_demo.sh"]
