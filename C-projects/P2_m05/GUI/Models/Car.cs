namespace GUI.Models;

// Definiera Car som arv från Vehicle.
public class Car : Vehicle
{
    // Anropa basklassens konstruktor.
    public Car(string regNr, string make, string model, int year, bool forSale)
        : base(regNr, make, model, year, forSale)
    {
    }

    // Returnera fordonstyp för listvisning.
    public override string VehicleType => "Bil";
}