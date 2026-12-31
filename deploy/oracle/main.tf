terraform {
  required_version = ">= 1.3"
  required_providers {
    oci = {
      source  = "oracle/oci"
      version = "~> 7.0"
    }
  }
}

variable "tenancy_ocid" { type = string }
variable "compartment_ocid" { type = string }
variable "region" {
  type        = string
  description = "Home region akun Always Free."
}
variable "ssh_public_key" {
  type        = string
  description = "Satu baris kunci publik SSH dari file .pub."
  validation {
    condition     = can(regex("^ssh-(rsa|ed25519) [A-Za-z0-9+/=]+", trimspace(var.ssh_public_key)))
    error_message = "Gunakan kunci publik SSH saja."
  }
}
variable "ssh_ipv4" {
  type        = string
  description = "Alamat IPv4 publik komputer pengelola, tanpa akhiran /32."
  validation {
    condition     = can(cidrnetmask(format("%s/32", var.ssh_ipv4)))
    error_message = "Gunakan satu alamat IPv4."
  }
}
variable "ad_index" {
  type    = number
  default = 0
}

provider "oci" {
  region = var.region
}
data "oci_identity_availability_domains" "home" {
  compartment_id = var.tenancy_ocid
}
data "oci_core_images" "ubuntu" {
  compartment_id = var.compartment_ocid
  shape          = "VM.Standard.A1.Flex"
  sort_by        = "TIMECREATED"
  sort_order     = "DESC"
  filter {
    name   = "display_name"
    values = ["^Canonical-Ubuntu-24[.]04(-Minimal)?-aarch64-.*"]
    regex  = true
  }
}

resource "oci_core_vcn" "kantin" {
  compartment_id = var.compartment_ocid
  cidr_blocks    = ["10.73.0.0/16"]
  display_name   = "kantin-nav"
  dns_label      = "kantinnav"
}
resource "oci_core_internet_gateway" "gateway" {
  compartment_id = var.compartment_ocid
  vcn_id         = oci_core_vcn.kantin.id
  display_name   = "kantin-internet"
  enabled        = true
}
resource "oci_core_route_table" "routes" {
  compartment_id = var.compartment_ocid
  vcn_id         = oci_core_vcn.kantin.id
  display_name   = "kantin-routes"
  route_rules {
    destination       = "0.0.0.0/0"
    destination_type  = "CIDR_BLOCK"
    network_entity_id = oci_core_internet_gateway.gateway.id
  }
}
resource "oci_core_security_list" "firewall" {
  compartment_id = var.compartment_ocid
  vcn_id         = oci_core_vcn.kantin.id
  display_name   = "kantin-web"
  egress_security_rules {
    protocol    = "all"
    destination = "0.0.0.0/0"
  }
  dynamic "ingress_security_rules" {
    for_each = [22, 80, 443]
    content {
      protocol = "6"
      source   = ingress_security_rules.value == 22 ? format("%s/32", var.ssh_ipv4) : "0.0.0.0/0"
      tcp_options {
        min = ingress_security_rules.value
        max = ingress_security_rules.value
      }
    }
  }
  ingress_security_rules {
    protocol = "1"
    source   = "0.0.0.0/0"
    icmp_options {
      type = 3
      code = 4
    }
  }
}
resource "oci_core_subnet" "web" {
  compartment_id    = var.compartment_ocid
  vcn_id            = oci_core_vcn.kantin.id
  display_name      = "kantin-public"
  cidr_block        = "10.73.1.0/24"
  dns_label         = "kantinweb"
  route_table_id    = oci_core_route_table.routes.id
  security_list_ids = [oci_core_security_list.firewall.id]
}
resource "oci_core_instance" "web" {
  compartment_id      = var.compartment_ocid
  availability_domain = data.oci_identity_availability_domains.home.availability_domains[var.ad_index].name
  display_name        = "kantin-nav"
  shape               = "VM.Standard.A1.Flex"
  shape_config {
    ocpus         = 1
    memory_in_gbs = 6
  }
  create_vnic_details {
    subnet_id        = oci_core_subnet.web.id
    assign_public_ip = true
  }
  source_details {
    source_type             = "image"
    source_id               = data.oci_core_images.ubuntu.images[0].id
    boot_volume_size_in_gbs = 50
  }
  metadata = { ssh_authorized_keys = trimspace(var.ssh_public_key) }
  lifecycle {
    prevent_destroy = true
    ignore_changes  = [source_details[0].source_id]
  }
}
output "ipv4" { value = oci_core_instance.web.public_ip }
