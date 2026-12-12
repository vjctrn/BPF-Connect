const CATEGORIES = [
  "Powder Actuated Tools (PAT)",
  "Powder Loads",
  "Drive Pins",
  "Gas Tools",
  "Gas Pins / Fuel Cells",
  "Nitro Ninja Tools",
  "Nitro Ninja Pins & Clips",
  "Ninja Overhead Poles",
  "Ninja Pole Adapters",
  "Rivets",
  "Riveters",
  "Insulation Fasteners",
  "Wire Hanging Systems",
  "Toggle Bolts / Screws",
  "Hooks / Hangers",
  "J Hooks",
  "Anchors / Concrete Screws",
  "Drill Bits",
  "Dump Carts",
  "Service Carts",
  "Air & Water Hoses",
];

function fillCategories(select, selected = "") {
  CATEGORIES.forEach((name) =>
    select.add(new Option(name, name, false, name === selected)),
  );
}
