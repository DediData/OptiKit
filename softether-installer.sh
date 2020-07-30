#!/bin/bash

## Check if firewalld is exist
function check-firewalld() {
	if [[ $(firewall-cmd --state) ]]; then
		FIREWALLD_INSTALLED="true"
		ZONE=$(firewall-cmd --get-default-zone)
	else
		FIREWALLD_INSTALLED="false"
	fi
}
check-firewalld

## Set firewalld rules
function set-firewalld-rules() {
	if [ "$FIREWALLD_INSTALLED" == "true" ]; then
		ZONE=$(firewall-cmd --get-default-zone)
		firewall-cmd --zone=$ZONE --add-service=openvpn --permanent
		firewall-cmd --zone=$ZONE --add-service=ipsec --permanent
		firewall-cmd --zone=$ZONE --add-service=https --permanent
		firewall-cmd --zone=$ZONE --add-port=992/tcp --permanent
		# 1194 UDP might not be opened
		# If you get TLS error, this may be the cause
		firewall-cmd --zone=$ZONE --add-port=1194/udp --permanent
		# NAT-T
		# Ref: https://blog.cles.jp/item/7295
		firewall-cmd --zone=$ZONE --add-port=500/udp --permanent
		firewall-cmd --zone=$ZONE --add-port=1701/udp --permanent
		firewall-cmd --zone=$ZONE --add-port=4500/udp --permanent
		# SoftEther
		firewall-cmd --zone=$ZONE --add-port=5555/tcp --permanent
		# For UDP Acceleration
		firewall-cmd --zone=$ZONE --add-port=40000-44999/udp --permanent
		firewall-cmd --reload
	fi
}
set-firewalld-rules

systemctl daemon-reload
systemctl enable softether-vpnserver
systemctl stop softether-vpnserver
systemctl start softether-vpnserver
systemctl status softether-vpnserver
echo ""
echo "Finished Installation! Please read this page for further information:"
echo "https://github.com/DediData/SoftEther-VPN-Installer"
